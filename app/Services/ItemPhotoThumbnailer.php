<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ItemPhotoThumbnailer
{
    public function make(string $originalPath, int $width): string
    {
        $disk = Storage::disk('local');

        try {
            if (! $disk->exists($originalPath)) {
                return $originalPath;
            }

            $originalAbsolutePath = $disk->path($originalPath);
            $modifiedAt = $disk->lastModified($originalPath);
            $imageInfo = @getimagesize($originalAbsolutePath);

            if ($imageInfo === false) {
                throw new RuntimeException('Unable to inspect an item photo for thumbnail generation.');
            }

            [$originalWidth, $originalHeight, $imageType] = $imageInfo;

            if ($originalWidth <= $width) {
                return $originalPath;
            }

            if ($originalWidth < 1 || $originalHeight < 1 || $originalWidth * $originalHeight > 40_000_000) {
                throw new RuntimeException('Item photo dimensions are outside the thumbnail safety limit.');
            }

            $decoder = match ($imageType) {
                IMAGETYPE_JPEG => 'imagecreatefromjpeg',
                IMAGETYPE_PNG => 'imagecreatefrompng',
                IMAGETYPE_WEBP => 'imagecreatefromwebp',
                IMAGETYPE_GIF => 'imagecreatefromgif',
                default => null,
            };

            if ($decoder === null || ! function_exists($decoder) || ! function_exists('imagejpeg')) {
                throw new RuntimeException('The item photo format is not supported by the installed GD library.');
            }

            $thumbnailPath = 'item-thumbs/' . hash('sha256', $originalPath . '|' . $modifiedAt . '|' . $width) . '.jpg';

            if ($disk->exists($thumbnailPath)) {
                return $thumbnailPath;
            }

            $source = @$decoder($originalAbsolutePath);

            if (! $source instanceof \GdImage) {
                throw new RuntimeException('GD could not decode an item photo for thumbnail generation.');
            }

            $height = max(1, (int) round($originalHeight * $width / $originalWidth));
            $thumbnail = imagecreatetruecolor($width, $height);

            if (! $thumbnail instanceof \GdImage) {
                imagedestroy($source);

                throw new RuntimeException('GD could not allocate an item photo thumbnail.');
            }

            $white = imagecolorallocate($thumbnail, 255, 255, 255);
            imagefill($thumbnail, 0, 0, $white);
            imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);

            $directory = dirname($thumbnailPath);
            $disk->makeDirectory($directory);

            $temporaryPath = $thumbnailPath . '.tmp-' . bin2hex(random_bytes(6));
            $temporaryAbsolutePath = $disk->path($temporaryPath);
            $finalAbsolutePath = $disk->path($thumbnailPath);
            $written = imagejpeg($thumbnail, $temporaryAbsolutePath, 75);

            imagedestroy($thumbnail);
            imagedestroy($source);

            if (! $written || ! @rename($temporaryAbsolutePath, $finalAbsolutePath)) {
                @unlink($temporaryAbsolutePath);

                if ($disk->exists($thumbnailPath)) {
                    return $thumbnailPath;
                }

                throw new RuntimeException('Unable to write an item photo thumbnail.');
            }

            return $thumbnailPath;
        } catch (Throwable $exception) {
            report($exception);

            return $originalPath;
        }
    }
}
