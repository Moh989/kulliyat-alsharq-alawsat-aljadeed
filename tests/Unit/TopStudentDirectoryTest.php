<?php

namespace Tests\Unit;

use App\Models\Depart;
use App\Models\TopStudent;
use App\Support\TopStudentDirectory;
use PHPUnit\Framework\TestCase;

class TopStudentDirectoryTest extends TestCase
{
    private function students()
    {
        $rows = [
            [1, '2024-2025', 1, 1], [2, '2025-2026', 10, 1],
            [3, '2025-2026', 2, 1], [4, '2025-2026', 1, 2],
            [5, null, null, null],
        ];
        return collect($rows)->map(function ($row) {
            [$id, $year, $rank, $depart] = $row;
            $student = new TopStudent();
            $student->forceFill([
                'id' => $id, 'student_name' => 'طالب '.$id, 'student_name_en' => 'Student '.$id,
                'academic_year' => $year, 'rank' => $rank,
            ]);
            $department = $depart ? (new Depart())->forceFill([
                'id' => $depart, 'depart_title' => 'قسم '.$depart, 'depart_title_en' => 'Department '.$depart,
            ]) : null;
            return $student->setRelation('rDepart', $department);
        });
    }

    public function test_the_latest_year_is_selected_and_ranks_sort_numerically(): void
    {
        $directory = TopStudentDirectory::make($this->students(), false);
        $this->assertSame('2025-2026', $directory['year']);
        $this->assertSame(['2025-2026', '2024-2025', 'unclassified'], $directory['years']);
        $this->assertSame([4, 3, 2], $directory['entries']->where('visible', true)->pluck('model.id')->all());
    }

    public function test_year_and_department_filters_apply_together(): void
    {
        $directory = TopStudentDirectory::make($this->students(), false, [
            'student_year' => '2025-2026', 'student_department' => 'depart-1',
        ]);
        $this->assertSame(2, $directory['visible_count']);
        $this->assertSame([3, 2], $directory['entries']->where('visible', true)->pluck('model.id')->all());
    }

    public function test_all_years_and_unknown_legacy_metadata_are_available(): void
    {
        $directory = TopStudentDirectory::make($this->students(), false, ['student_year' => 'all']);
        $this->assertSame(5, $directory['visible_count']);
        $this->assertArrayHasKey('unassigned', $directory['departments']);
        $directory = TopStudentDirectory::make($this->students(), false, ['student_year' => 'unclassified']);
        $this->assertSame(1, $directory['visible_count']);
    }

    public function test_invalid_or_array_query_values_fall_back_to_valid_defaults(): void
    {
        foreach (['unknown', ['unexpected']] as $value) {
            $directory = TopStudentDirectory::make($this->students(), false, [
                'student_year' => $value, 'student_department' => $value,
            ]);
            $this->assertSame('2025-2026', $directory['year']);
            $this->assertSame('all', $directory['department']);
        }
    }

    public function test_a_combination_with_no_matches_has_zero_results(): void
    {
        $directory = TopStudentDirectory::make($this->students(), false, [
            'student_year' => '2024-2025', 'student_department' => 'depart-2',
        ]);
        $this->assertSame(0, $directory['visible_count']);
    }

    public function test_free_text_departments_remain_filterable_in_both_languages(): void
    {
        $students = $this->students();
        $student = $students->last();
        $student->department = 'قسم قديم';
        $student->department_en = 'Legacy department';
        $arabic = TopStudentDirectory::make($students, false);
        $english = TopStudentDirectory::make($students, true);
        $arabicEntry = $arabic['entries']->firstWhere('model.id', 5);
        $englishEntry = $english['entries']->firstWhere('model.id', 5);
        $this->assertSame($arabicEntry['department_key'], $englishEntry['department_key']);
        $this->assertSame('Legacy department', $englishEntry['department']);
        $this->assertSame('Student 5', $englishEntry['name']);
    }

    public function test_an_empty_directory_has_safe_defaults(): void
    {
        $directory = TopStudentDirectory::make(collect(), false);
        $this->assertSame('all', $directory['year']);
        $this->assertSame(0, $directory['visible_count']);
        $this->assertSame([], $directory['years']);
    }
}
