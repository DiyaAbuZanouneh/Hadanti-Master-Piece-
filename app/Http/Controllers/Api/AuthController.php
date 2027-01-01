<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RememberLocale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone'    => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role'     => ['required', 'in:parent,owner'],
        ]);

        $user = User::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'phone'         => $data['phone'] ?? null,
            'password_hash' => $data['password'],
            'role'          => $data['role'],
            'locale'        => RememberLocale::fromRequest($request) ?? 'ar',
        ]);

        // No token yet: the email must be verified first
        return response()->json([
            'message' => 'Account created, verify your email',
            'email'   => $user->email,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return response()->json([
                'message' => 'The email or password is incorrect',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'This account is not active',
            ], 403);
        }

        // A teacher the owner deactivated cannot sign in
        if ($user->role === 'teacher' && $user->teacher?->status !== 'active') {
            return response()->json([
                'message' => 'This account is not active',
            ], 403);
        }

        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'Email not verified',
                'code'    => 'email_unverified',
            ], 403);
        }

        return response()->json([
            'message' => 'Logged in successfully',
            'user'    => $user,
            'token'   => $user->issueToken($request->boolean('remember')),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }
}