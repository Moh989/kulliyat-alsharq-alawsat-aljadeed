<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

final class CampusPhoto
{
    public const DEFAULT_PATH = 'meuc-design/images/campus-beige.jpg';

    private static function pointer(): string
    {
        return storage_path('app/meuc-campus-photo.txt');
    }

    private static function filename(): ?string
    {
        $pointer = self::pointer();
        $filename = is_readable($pointer) ? trim(File::get($pointer)) : '';

        return preg_match('/\Ameuc-campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename)
            ? $filename : null;
    }

    public static function path(): string
    {
        $filename = self::filename();

        return $filename !== null && is_file(public_path('uploads/'.$filename))
            ? 'uploads/'.$filename : self::DEFAULT_PATH;
    }

    public static function save(?UploadedFile $photo): void
    {
        $previous = self::filename();
        $filename = null;

        if ($photo !== null) {
            $extension = match ($photo->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new \InvalidArgumentException('Unsupported campus photo format.'),
            };
            $filename = 'meuc-campus-'.bin2hex(random_bytes(16)).'.'.$extension;
            $photo->move(public_path('uploads'), $filename);
        }

        try {
            // Switch the setting only after the complete image is available.
            File::replace(self::pointer(), $filename ?? '');
        } catch (\Throwable $error) {
            if ($filename !== null) {
                File::delete(public_path('uploads/'.$filename));
            }
            throw $error;
        }

        // Delete only files owned by this setting; the original image stays available.
        if ($previous !== null && is_file(public_path('uploads/'.$previous))) {
            File::delete(public_path('uploads/'.$previous));
        }
    }
}
