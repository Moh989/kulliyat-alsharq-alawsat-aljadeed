<?php

namespace App\Support;

use App\Models\InstitutionalResource;
use Illuminate\Support\Facades\Storage;

final class ResourceDocuments
{
    public const PREVIEW_MIMES = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    public static function organization(InstitutionalResource $resource): bool
    {
        return $resource->kind === 'organization' || ($resource->slug && (SiteContent::bindings()['organization'] ?? null) === $resource->slug);
    }

    public static function path(InstitutionalResource $resource, string $language): ?string
    {
        $path = $language === 'en' ? $resource->document_en : $resource->document;
        // Organization charts always use their own language's approved file.
        if (!$path && $language === 'en' && !self::organization($resource)) $path = $resource->document;
        return is_string($path) && !str_contains($path, '..') && preg_match('~^institutional-documents/[A-Za-z0-9._-]+$~D', $path)
            && Storage::disk('local')->fileExists($path) ? $path : null;
    }

    public static function mime(?string $path): ?string
    {
        return $path ? (Storage::disk('local')->mimeType($path) ?: null) : null;
    }

    public static function filename(InstitutionalResource $resource, string $language, string $path): string
    {
        if (self::organization($resource)) return 'organizational-chart-'.$language.'.'.pathinfo($path, PATHINFO_EXTENSION);
        return $resource->kind === Lectures::KIND ? Lectures::filename($resource, $path) : basename($path);
    }
}
