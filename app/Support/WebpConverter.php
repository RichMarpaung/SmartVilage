<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebpConverter
{
    /**
     * Convert an image (UploadedFile, file path, or binary content) to WebP format.
     */
    public static function toWebp(UploadedFile|string $source, int $maxDimension = 800, int $quality = 80): ?string
    {
        $raw = null;
        if ($source instanceof UploadedFile) {
            $raw = (string) file_get_contents($source->getRealPath());
        } elseif (is_string($source) && @is_file($source)) {
            $raw = (string) file_get_contents($source);
        } elseif (is_string($source)) {
            $raw = $source;
        }

        if (empty($raw)) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if (! $image) {
            return null;
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($maxDimension > 0 && ($width > $maxDimension || $height > $maxDimension)) {
            if ($width >= $height) {
                $newWidth = $maxDimension;
                $newHeight = (int) round(($height / $width) * $maxDimension);
            } else {
                $newHeight = $maxDimension;
                $newWidth = (int) round(($width / $height) * $maxDimension);
            }

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);

            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        } else {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $success = imagewebp($image, null, $quality);
        $content = ob_get_clean();
        imagedestroy($image);

        return ($success && is_string($content)) ? $content : null;
    }

    /**
     * Convert and store an uploaded image directly as a .webp file on the specified disk.
     */
    public static function storeAsWebp(
        UploadedFile|string $source,
        string $directory,
        string $disk = 'local',
        int $maxDimension = 800,
        int $quality = 80
    ): string {
        $webpContent = self::toWebp($source, $maxDimension, $quality);

        $filename = (string) Str::ulid().'.webp';
        $path = trim($directory, '/').'/'.$filename;

        if ($webpContent !== null) {
            Storage::disk($disk)->put($path, $webpContent);

            return $path;
        }

        // Fallback if conversion fails
        if ($source instanceof UploadedFile) {
            return (string) $source->store($directory, $disk);
        }

        throw new \RuntimeException('Gagal mengonversi gambar ke format WebP.');
    }
}
