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

class Photo extends Model
{
    use HasFactory, \App\Models\Concerns\LocalizedMedia;

    protected $fillable = [
        'photo',
        'caption',
        'caption_en',
        'language_id',
        'album_id'
    ];

    public function rLanguage()
    {
        return $this->belongsTo(Language::class, 'language_id');
    }

    public function album()
    {
        return $this->belongsTo(Album::class, 'album_id');
    }
}
