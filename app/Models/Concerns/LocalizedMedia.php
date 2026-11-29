<?php

namespace App\Models\Concerns;

use App\Models\Language;

trait LocalizedMedia
{
    public function scopeForLanguage($query, $languageId)
    {
        $defaultId = Language::where('is_default', 'Yes')->value('id');
        return $query->whereIn('language_id', array_filter([$languageId, $defaultId]));
    }

    public function localized(string $field): string
    {
        $english = session('session_short_name') === 'en' ? $this->getAttribute($field.'_en') : null;
        return trim((string) $english) !== '' ? (string) $english : (string) $this->getAttribute($field);
    }
}
