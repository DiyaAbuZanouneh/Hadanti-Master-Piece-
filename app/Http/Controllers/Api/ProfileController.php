<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CloudImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

// The signed-in parent's, owner's or teacher's own account; the email stays as registered
class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request, CloudImages $images): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['photo']);

        $old = null;

        if ($request->hasFile('photo')) {
            try {
                $data['photo'] = $images->upload($request->file('photo'), 'hadanti/users');
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['message' => 'Photo upload failed, try again'], 502);
            }

            $old = $user->photo;
        }

        $user->update($data);

        // The old picture goes only after the new one is saved
        $images->delete($old);

        return response()->json([
            'message' => 'Profile updated',
            'user'    => $user,
        ]);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password'         => [
                'required', 'confirmed', 'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ]);

        $user = $request->user();

        $user->update(['password_hash' => $data['password']]);

        // Any other device signed in with the old password is closed
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed']);
    }
}
