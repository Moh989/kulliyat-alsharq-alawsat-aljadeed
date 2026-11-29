<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class OfficialCounters
{
    public static function load(): array
    {
        $path = storage_path('app/meuc-counter-values.json');
        $data = is_readable($path) ? json_decode(File::get($path), true) : null;
        return is_array($data) ? $data : (OfficialContent::manifest()['counters'] ?? []);
    }

    public static function save(array $values, string $source, ?string $reportedYear): void
    {
        $counters = [];
        foreach (array_keys(HomeCounterVisibility::LABELS) as $key) {
            $counters[$key] = ['value' => isset($values[$key]) ? (int) $values[$key] : null,
                'source_url' => $source, 'reported_year' => $reportedYear, 'checked_at' => now()->toIso8601String()];
        }
        File::replace(storage_path('app/meuc-counter-values.json'), json_encode($counters, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
