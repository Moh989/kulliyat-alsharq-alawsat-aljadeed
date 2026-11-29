<?php

namespace App\Support;

final class GraduateDirectory
{
    public static function label(?string $value, bool $english): string
    {
        if (!$english) return (string) $value;
        return [
            'القانون'=>'Law', 'قانون'=>'Law', 'علوم الحياة'=>'Biology',
            'صباحي'=>'Morning', 'مسائي'=>'Evening', 'الأول'=>'First', 'الثاني'=>'Second',
        ][trim((string) $value)] ?? (string) $value;
    }
}
