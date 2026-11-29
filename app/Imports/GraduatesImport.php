<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Imports;

use App\Models\Graduate;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeSheet;

class GraduatesImport implements ToModel, WithStartRow, SkipsEmptyRows, WithEvents
{
    protected $headerMap = [];
    protected $importedCount = 0;
    protected $nextGradId = null;

    /**
     * Start reading data from row 2 (skip header row)
     */
    public function startRow(): int
    {
        return 2;
    }

    /**
     * Read the first row to build a column mapping
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestColumn = $sheet->getHighestColumn();
                $headerRow = $sheet->rangeToArray('A1:' . $highestColumn . '1', null, true, false)[0];

                // Map for Arabic & English header names
                $knownHeaders = [
                    'الاسم' => 'grad_name', 'اسم الطالب' => 'grad_name', 'اسم' => 'grad_name',
                    'grad_name' => 'grad_name', 'name' => 'grad_name',
                    'القسم' => 'grad_depart', 'قسم' => 'grad_depart',
                    'grad_depart' => 'grad_depart', 'department' => 'grad_depart', 'depart' => 'grad_depart',
                    'نوع الدراسة' => 'study_type', 'الدراسة' => 'study_type',
                    'study_type' => 'study_type', 'type' => 'study_type', 'study' => 'study_type',
                    'الدور' => 'trial', 'دور' => 'trial',
                    'trial' => 'trial', 'round' => 'trial',
                    'سنة التخرج' => 'accept_year', 'السنة' => 'accept_year', 'سنة القبول' => 'accept_year',
                    'accept_year' => 'accept_year', 'year' => 'accept_year', 'graduation_year' => 'accept_year',
                    'الرقم' => 'grad_id', 'رقم' => 'grad_id', 'ت' => 'grad_id',
                    'grad_id' => 'grad_id', 'id' => 'grad_id',
                ];

                foreach ($headerRow as $colIndex => $headerValue) {
                    if ($headerValue === null) continue;
                    $cleaned = trim(mb_strtolower($headerValue));
                    if (isset($knownHeaders[$cleaned])) {
                        $this->headerMap[$colIndex] = $knownHeaders[$cleaned];
                    }
                }
            },
        ];
    }

    /**
     * Process each row using index-based access with the header map
     */
    public function model(array $row)
    {
        $data = [];
        foreach ($this->headerMap as $colIndex => $field) {
            $val = isset($row[$colIndex]) ? trim((string)$row[$colIndex]) : null;
            if ($val !== '' && $val !== null) {
                $data[$field] = $val;
            }
        }

        // Name is required
        if (empty($data['grad_name'])) {
            return null;
        }

        $this->importedCount++;

        // Auto-assign grad_id if not provided
        $gradId = $data['grad_id'] ?? null;
        if (empty($gradId)) {
            if ($this->nextGradId === null) {
                $this->nextGradId = (Graduate::max('grad_id') ?? 0) + 1;
            } else {
                $this->nextGradId++;
            }
            $gradId = $this->nextGradId;
        }

        return new Graduate([
            'grad_id'     => $gradId,
            'grad_name'   => $data['grad_name'],
            'grad_depart' => $data['grad_depart'] ?? null,
            'study_type'  => $data['study_type'] ?? null,
            'trial'       => $data['trial'] ?? null,
            'accept_year' => $data['accept_year'] ?? null,
        ]);
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }
}
