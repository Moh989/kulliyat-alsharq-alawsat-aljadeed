<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class TopStudentDirectory
{
    public static function make(Collection $students, bool $english, array $query = []): array
    {
        $entries = $students->map(function ($student) use ($english) {
            $depart = $student->relationLoaded('rDepart') ? $student->rDepart : null;
            $arabic = trim((string) ($depart->depart_title ?? $student->department));
            $translated = trim((string) ($depart->depart_title_en ?? $student->department_en));
            $department = $english ? ($translated ?: $arabic) : ($arabic ?: $translated);
            $departmentKey = $depart ? 'depart-'.$depart->id
                : (($arabic ?: $translated) !== '' ? 'name-'.hash('sha256', $arabic ?: $translated) : 'unassigned');

            return [
                'model' => $student,
                'name' => $english ? ($student->student_name_en ?: $student->student_name) : $student->student_name,
                'year' => trim((string) $student->academic_year) ?: 'unclassified',
                'department' => $department,
                'department_key' => $departmentKey,
                'rank' => is_numeric($student->rank) && (int) $student->rank > 0 ? (int) $student->rank : null,
            ];
        })->sort(function ($a, $b) {
            $year = strnatcmp($b['year'] === 'unclassified' ? '' : $b['year'], $a['year'] === 'unclassified' ? '' : $a['year']);
            return $year ?: (($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX))
                ?: ($a['model']->id <=> $b['model']->id);
        })->values();

        $years = $entries->pluck('year')->unique()->values()->all();
        $departments = $entries->mapWithKeys(fn ($entry) => [
            $entry['department_key'] => $entry['department'] ?: ($english ? 'Department unspecified' : 'قسم غير محدد'),
        ])->sort(SORT_NATURAL | SORT_FLAG_CASE)->all();

        $defaultYear = $years[0] ?? 'all';
        $year = is_string($query['student_year'] ?? null) ? $query['student_year'] : $defaultYear;
        if ($year !== 'all' && !in_array($year, $years, true)) {
            $year = $defaultYear;
        }
        $department = is_string($query['student_department'] ?? null) ? $query['student_department'] : 'all';
        if ($department !== 'all' && !array_key_exists($department, $departments)) {
            $department = 'all';
        }

        $entries = $entries->map(function ($entry) use ($year, $department) {
            $entry['visible'] = ($year === 'all' || $entry['year'] === $year)
                && ($department === 'all' || $entry['department_key'] === $department);
            return $entry;
        });

        return [
            'entries' => $entries, 'years' => $years, 'departments' => $departments,
            'year' => $year, 'department' => $department, 'default_year' => $defaultYear,
            'visible_count' => $entries->where('visible', true)->count(),
        ];
    }
}
