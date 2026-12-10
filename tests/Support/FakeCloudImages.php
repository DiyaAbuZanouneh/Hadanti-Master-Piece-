<?php

namespace Tests\Support;

use App\Services\CloudImages;
use Illuminate\Http\UploadedFile;

// Stands in for Cloudinary: remembers what was uploaded and deleted, and never touches the network
class FakeCloudImages extends CloudImages
{
    public array $uploaded = [];
    public array $deleted = [];

    public function upload(UploadedFile $file, string $folder): string
    {
        $url = "https://res.cloudinary.test/image/upload/v1/{$folder}/" . count($this->uploaded) . '.jpg';
        $this->uploaded[] = $url;

        return $url;
    }

    public function delete(?string $photo): void
    {
        if ($photo) {
            $this->deleted[] = $photo;
        }
    }
}
