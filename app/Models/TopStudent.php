<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_name',
        'student_name_en',
        'photo',
        'academic_year',
        'department',
        'department_en',
        'rank',
        'gpa',
        'notes',
        'depart_id',
    ];

    public function rDepart()
    {
        return $this->belongsTo(Depart::class, 'depart_id');
    }
}
