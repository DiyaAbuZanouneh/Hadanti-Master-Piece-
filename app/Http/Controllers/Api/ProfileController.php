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
            'name'         => ['required', 'string', 'max:150'],
            'phone'        => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'photo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_cover' => ['sometimes', 'boolean'],
        ]);

        unset($data['photo'], $data['cover'], $data['remove_cover']);

        // column => folder of the pictures that may arrive
        $folders = ['photo' => 'hadanti/users', 'cover' => 'hadanti/covers'];
        $old = [];

        foreach ($folders as $field => $folder) {
            if (! $request->hasFile($field)) {
                continue;
            }

            try {
                $data[$field] = $images->upload($request->file($field), $folder);
            } catch (\Throwable $e) {
                report($e);

                // Nothing is kept from a failed request
                foreach (array_keys($old) as $done) {
                    $images->delete($data[$done]);
                }

                return response()->json(['message' => 'Photo upload failed, try again'], 502);
            }

            $old[$field] = $user->{$field};
        }

        if ($request->boolean('remove_cover') && ! $request->hasFile('cover')) {
            $data['cover'] = null;
            $old['cover'] = $user->cover;
        }

        $user->update($data);

        // The old pictures go only after the new ones are saved
        foreach ($old as $url) {
            $images->delete($url);
        }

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
