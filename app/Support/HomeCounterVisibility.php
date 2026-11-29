<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

final class HomeCounterVisibility
{
    public const LABELS = [
        'students' => 'طالب وطالبة',
        'faculty' => 'تدريسي ملاك',
        'lecturers' => 'تدريسي محاضر',
        'staff' => 'موظف',
        'departments' => 'قسم علمي وإنساني',
        'labs' => 'مختبر',
    ];

    private static function path(): string
    {
        return storage_path('app/meuc-home-counter-visibility.json');
    }

    public static function load(): array
    {
        $keys = array_keys(self::LABELS);
        $path = self::path();
        if (!File::exists($path)) {
            return ['enabled' => true, 'visible' => $keys];
        }

        $settings = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        return [
            'enabled' => $settings['enabled'],
            'visible' => array_values(array_intersect($keys, $settings['visible'])),
        ];
    }

    public static function save(bool $enabled, array $visible): void
    {
        $settings = [
            'enabled' => $enabled,
            'visible' => array_values(array_intersect(array_keys(self::LABELS), $visible)),
        ];
        File::replace(self::path(), json_encode($settings, JSON_THROW_ON_ERROR)."\n");
    }
}
