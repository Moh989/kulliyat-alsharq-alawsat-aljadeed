<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class ProfilePhoto
{
    public static function store(UploadedFile $photo): string
    {
        $filename = $photo->hashName();
        $photo->move(public_path('uploads'), $filename);

        return $filename;
    }

    public static function delete(?string $filename): void
    {
        // An empty photo must never resolve to the uploads directory itself.
        if ($filename === null || trim($filename) === ''
            || basename($filename) !== $filename || str_contains($filename, '\\')) {
            return;
        }

        $path = public_path('uploads/'.$filename);
        if (is_file($path) && !is_link($path)) {
            unlink($path);
        }
    }
}
