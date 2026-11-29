<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class HomePageVideo
{
    private const DEFAULT_ID = 'wH3okmrfQDg';

    public static function url(): string
    {
        $path = storage_path('app/meuc-home-video-id.txt');
        $id = is_readable($path) ? trim(File::get($path)) : '';
        if (!preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id)) {
            $id = self::DEFAULT_ID;
        }

        return 'https://www.youtube.com/watch?v='.$id;
    }

    public static function idFromUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $id = '';
        if ($host === 'youtu.be') {
            $id = substr($path, 1);
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? '';
            } elseif (preg_match('~\A/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?\z~', $path, $match)) {
                $id = $match[1];
            }
        }

        if (!is_string($id) || !preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id)) {
            return null;
        }

        return $id;
    }
}
