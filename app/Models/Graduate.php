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

class Graduate extends Model
{
    use HasFactory;

    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'grad_id';

    protected $fillable = [
        'grad_id',
        'grad_name',
        'grad_depart',
        'study_type',
        'trial',
        'aveg',
        'accept_year',
        'language_id',
    ];

    public function rLanguage()
    {
        return $this->belongsTo(Language::class, 'language_id');
    }
}
