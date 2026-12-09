<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

// The signed-in parent's or owner's own account; the email stays as registered
class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['photo']);

        if ($request->hasFile('photo')) {
            try {
                $upload = Cloudinary::uploadApi()->upload(
                    $request->file('photo')->getRealPath(),
                    ['folder' => 'hadanti/users']
                );
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['message' => 'Photo upload failed, try again'], 502);
            }

            // The old picture goes only after the new one is saved
            $old = $user->photo;
            $data['photo'] = $upload['secure_url'];
        }

        $user->update($data);

        if (isset($old)) {
            $this->deletePhoto($old);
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

    private function deletePhoto(?string $photo): void
    {
        if (! $photo) {
            return;
        }

        if (! str_starts_with($photo, 'http')) {
            Storage::disk('public')->delete($photo);

            return;
        }

        if (preg_match('#/upload/(?:v\d+/)?(.+)\.[a-z0-9]+$#i', $photo, $m)) {
            try {
                Cloudinary::uploadApi()->destroy($m[1]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
