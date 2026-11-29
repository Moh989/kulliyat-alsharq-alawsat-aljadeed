<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadCenter extends Model
{
    protected $fillable = [
        'file_title',
        'file_description',
        'file_upload',
        'is_share',
        'show_on_home',
        'tags',
        'language_id'
    ];

    public function rLanguage()
    {
        return $this->belongsTo(Language::class, 'language_id');
    }
    
        public function rAdmin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
