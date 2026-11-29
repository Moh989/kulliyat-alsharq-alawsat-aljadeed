<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class ContentImages
{
    public static function store(UploadedFile $file): string
    {
        $name='institution-'.Str::uuid().'.'.$file->extension();
        $file->move(public_path('uploads'),$name);
        return 'uploads/'.$name;
    }

    public static function deleteOwned(?string $path): void
    {
        if ($path && preg_match('~\Auploads/institution-[a-f0-9-]+\.(?:png|jpe?g|webp)\z~',$path)) File::delete(public_path($path));
    }
}
