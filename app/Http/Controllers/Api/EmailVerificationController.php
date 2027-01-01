<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RememberLocale;
use App\Mail\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailVerificationController extends Controller
{
    private const EXPIRES_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = $this->findUnverified($data['email']);

        if ($user) {
            $code = (string) random_int(100000, 999999);

            Cache::put($this->codeKey($user), Hash::make($code), now()->addMinutes(self::EXPIRES_MINUTES));
            Cache::forget($this->attemptsKey($user));

            rescue(fn () => Mail::to($user)
                // in the language of the page that asked for the code
                ->locale(RememberLocale::fromRequest($request) ?? $user->preferredLocale())
                ->send(new EmailVerificationOtp($code, self::EXPIRES_MINUTES, $user->name)));
        }

        // Same answer either way, so registered emails cannot be discovered
        return response()->json([
            'message' => 'If this account needs verification, a code was sent',
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'code'     => ['required', 'digits:6'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $user = $this->findUnverified($data['email']);
        $hash = $user ? Cache::get($this->codeKey($user)) : null;

        if (! $hash) {
            return $this->invalidCode();
        }

        $key = $this->attemptsKey($user);
        Cache::add($key, 0, now()->addMinutes(self::EXPIRES_MINUTES));

        if (Cache::increment($key) > self::MAX_ATTEMPTS || ! Hash::check($data['code'], $hash)) {
            return $this->invalidCode();
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        Cache::forget($this->codeKey($user));
        Cache::forget($key);

        return response()->json([
            'message' => 'Email verified',
            'user'    => $user,
            'token'   => $user->issueToken($request->boolean('remember')),
        ]);
    }

    private function findUnverified(string $email): ?User
    {
        return User::where('email', $email)
            ->whereNull('email_verified_at')
            ->where('status', 'active')
            ->whereIn('role', ['parent', 'owner'])
            ->first();
    }

    private function codeKey(User $user): string
    {
        return 'email-otp:' . $user->id;
    }

    private function attemptsKey(User $user): string
    {
        return 'email-otp-attempts:' . $user->id;
    }

    private function invalidCode(): JsonResponse
    {
        return response()->json(['message' => 'The code is invalid or expired'], 400);
    }
}