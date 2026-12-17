<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageService
{
    public function store(UploadedFile $file, string $folder = 'members'): string
    {
        $source = imagecreatefromstring($file->get());

        if ($source === false) {
            throw new \RuntimeException('Berkas gambar tidak dapat dibaca.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $max = 800;

        if ($width > $max || $height > $max) {
            $ratio = min($max / $width, $max / $height);
            $newWidth = (int) round($width * $ratio);
            $newHeight = (int) round($height * $ratio);
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($source);
            $source = $resized;
        }

        ob_start();
        $encoded = imagewebp($source, null, 80);
        $binary = ob_get_clean();
        imagedestroy($source);

        if (! $encoded || $binary === false || $binary === '') {
            throw new \RuntimeException('Berkas gambar gagal dikonversi ke WebP.');
        }

        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
