<?php

namespace App\Support;

final class OfficialContent
{
    public static function manifest(): array
    {
        $path = storage_path('app/meuc-official-content.json');
        if (!is_readable($path)) return [];
        $data = json_decode(file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    public static function ready(): bool
    {
        return (self::manifest()['source'] ?? '') === 'https://meuc.edu.iq/'
            && !empty(self::manifest()['published']);
    }
}
