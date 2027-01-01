<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();


        $emailChanged = $request->input('email') !== $user->email;

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => $emailChanged
                ? ['required', 'string', 'current_password:sanctum']
                : ['exclude'],
        ]);

        unset($data['photo'], $data['current_password']);

        if ($request->hasFile('photo')) {
            try {
                $upload = Cloudinary::uploadApi()->upload(
                    $request->file('photo')->getRealPath(),
                    ['folder' => 'hadanti/admins']
                );
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['message' => 'Photo upload failed, try again'], 502);
            }

            $this->deletePhoto($user->photo);
            $data['photo'] = $upload['secure_url'];
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profile updated',
            'user'    => $user,
        ]);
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