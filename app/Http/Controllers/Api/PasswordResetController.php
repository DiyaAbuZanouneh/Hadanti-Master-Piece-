<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RememberLocale;
use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

// Forgotten password for every role: a code by email, then a new password
class PasswordResetController extends Controller
{
    private const EXPIRES_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = $this->findUser($data['email']);

        if ($user) {
            $code = (string) random_int(100000, 999999);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($code), 'created_at' => now()]
            );
            Cache::forget($this->attemptsKey($user));

            rescue(fn () => Mail::to($user)
                // in the language of the page that asked for the code
                ->locale(RememberLocale::fromRequest($request) ?? $user->preferredLocale())
                ->send(new PasswordResetOtp($code, self::EXPIRES_MINUTES, $user->name)));
        }

        // Same answer either way, so registered emails cannot be discovered
        return response()->json([
            'message' => 'If this email has an account, a code was sent',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'code'     => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $this->findUser($data['email']);
        $record = $user
            ? DB::table('password_reset_tokens')->where('email', $user->email)->first()
            : null;

        if (! $record || Carbon::parse($record->created_at)->addMinutes(self::EXPIRES_MINUTES)->isPast()) {
            return $this->invalidCode();
        }

        $key = $this->attemptsKey($user);
        Cache::add($key, 0, now()->addMinutes(self::EXPIRES_MINUTES));

        if (Cache::increment($key) > self::MAX_ATTEMPTS || ! Hash::check($data['code'], $record->token)) {
            return $this->invalidCode();
        }

        // The code came to this inbox, so the email is proven too, and a
        // temporary password given by the owner is no longer needed
        $user->forceFill([
            'password_hash'        => $data['password'],
            'must_change_password' => false,
            'email_verified_at'    => $user->email_verified_at ?? now(),
        ])->save();
        $user->tokens()->delete();

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        Cache::forget($key);

        return response()->json(['message' => 'Password changed']);
    }

    private function findUser(string $email): ?User
    {
        return User::where('email', $email)
            ->where('status', 'active')
            ->first();
    }

    private function attemptsKey(User $user): string
    {
        return 'password-otp-attempts:' . $user->id;
    }

    private function invalidCode(): JsonResponse
    {
        return response()->json(['message' => 'The code is invalid or expired'], 400);
    }
}
