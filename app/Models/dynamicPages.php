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

class dynamicPages extends Model
{
    use HasFactory;

    public const LOCATIONS = [
        'home' => 'الرئيسية — بدون قسم',
        'administration' => 'قسم إداري',
        'educational' => 'قسم أكاديمي',
    ];

    public function setPageDetailEnAttribute($value): void
    {
        if(is_string($value)){
            // Rich text editors submit <p><br></p> for an untouched empty translation.
            $plain=html_entity_decode(strip_tags(preg_replace('/<!--.*?-->/s','',$value)),ENT_QUOTES|ENT_HTML5,'UTF-8');
            $plain=preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]/u','',$plain);
            if($plain===''&&!preg_match('/<(?:img|video|audio|iframe|table)\b/i',$value))$value=null;
        }
        $this->attributes['page_detail_en']=$value;
    }

    public function rDepart()
    {
        return $this->belongsTo(Depart::class, 'depart_id');
    }

    public function getPageLocationAttribute(): string
    {
        return (int) $this->depart_id === 0 ? 'home' : ($this->rDepart?->depart_category ?? 'missing');
    }

    public function getLocationLabelAttribute(): string
    {
        return self::LOCATIONS[$this->page_location] ?? 'قسم غير متاح — أعد تحديد التبعية';
    }
    
    public function rLanguage()
    {
        return $this->belongsTo(Language::class, 'language_id');
    }

    public function rAdmin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
