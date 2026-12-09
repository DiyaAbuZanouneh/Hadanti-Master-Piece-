<?php

namespace App\Services;

use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Public pictures (profile photos, nursery logo and gallery) live on Cloudinary
class CloudImages
{
    // Returns the picture's https address; throws when Cloudinary refuses
    public function upload(UploadedFile $file, string $folder): string
    {
        return Cloudinary::uploadApi()->upload($file->getRealPath(), ['folder' => $folder])['secure_url'];
    }

    public function delete(?string $photo): void
    {
        if (! $photo) {
            return;
        }

        // Older rows hold a path on the public disk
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
