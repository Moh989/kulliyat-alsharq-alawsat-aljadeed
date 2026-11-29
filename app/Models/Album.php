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

class Album extends Model
{
    use HasFactory, \App\Models\Concerns\LocalizedMedia;

    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'photo',
        'label',
        'description',
        'description_en',
        'language_id'
    ];

    public function rLanguage()
    {
        return $this->belongsTo(Language::class, 'language_id');
    }

    public function photos()
    {
        return $this->hasMany(Photo::class);
    }
}
