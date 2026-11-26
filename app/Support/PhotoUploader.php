<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores turf photos on the public disk, resized to a maximum of 1600 px wide (Section 5.3.2).
 */
class PhotoUploader
{
    public function store(UploadedFile $file, string $dir = 'ArenaImages'): string
    {
        $maxWidth = config('turfz.photo_max_width');
        $info = @getimagesize($file->getRealPath());

        if (! $info || $info[0] <= $maxWidth || ! function_exists('imagecreatetruecolor')
            || ! function_exists('imagejpeg') || ! function_exists('imagepng')) {
            return $file->store($dir, 'public');
        }

        [$width, $height, $type] = $info;
        $source = match ($type) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file->getRealPath()) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($file->getRealPath()) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => false,
        };
        if (! $source) {
            return $file->store($dir, 'public');
        }

        $newHeight = (int) round($height * $maxWidth / $width);
        $resized = imagecreatetruecolor($maxWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);

        ob_start();
        $type === IMAGETYPE_PNG ? imagepng($resized, null, 6) : imagejpeg($resized, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($source);
        imagedestroy($resized);

        $path = $dir.'/'.Str::random(40).($type === IMAGETYPE_PNG ? '.png' : '.jpg');
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }
}
