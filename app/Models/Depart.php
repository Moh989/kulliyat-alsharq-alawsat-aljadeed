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

class Depart extends Model
{
    use HasFactory;

    /**
     * أنواع الأقسام المتاحة (مستوى الهيكل التنظيمي)
     */
    const TYPE_DEPARTMENT = 'department';   // قسم
    const TYPE_DIVISION = 'division';       // شعبة
    const TYPE_UNIT = 'unit';               // وحدة

    /**
     * تصنيفات الأقسام
     */
    const CATEGORY_EDUCATIONAL = 'educational';     // اكاديمي
    const CATEGORY_ADMINISTRATION = 'administration'; // اداري

    /**
     * قائمة الأنواع مع أسمائها بالعربية
     */
    public static function getTypes()
    {
        return [
            self::TYPE_DEPARTMENT => 'قسم',
            self::TYPE_DIVISION => 'شعبة',
            self::TYPE_UNIT => 'وحدة',
        ];
    }

    /**
     * قائمة التصنيفات مع أسمائها بالعربية
     */
    public static function getCategories()
    {
        return [
            self::CATEGORY_EDUCATIONAL => 'اكاديمي',
            self::CATEGORY_ADMINISTRATION => 'اداري',
        ];
    }

    /**
     * القواعد: أي نوع يمكن أن يكون أباً لأي نوع
     * شعبة -> تابعة لقسم
     * وحدة -> تابعة لقسم أو شعبة
     */
    public static function getAllowedParentTypes()
    {
        return [
            self::TYPE_DEPARTMENT => [self::TYPE_DEPARTMENT],                // يمكن أن يتبع القسم لقسم آخر
            self::TYPE_DIVISION => [self::TYPE_DEPARTMENT],                 // الشعبة تتبع لقسم
            self::TYPE_UNIT => [self::TYPE_DEPARTMENT, self::TYPE_DIVISION], // الوحدة تتبع لقسم أو شعبة
        ];
    }

    /**
     * العلاقة مع القسم الأب
     */
    public function parent()
    {
        return $this->belongsTo(Depart::class, 'parent_id');
    }

    /**
     * العلاقة مع الأقسام الأبناء
     */
    public function children()
    {
        return $this->hasMany(Depart::class, 'parent_id');
    }

    /**
     * جلب كل الأبناء بشكل متداخل (recursive)
     */
    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }

    /**
     * اسم النوع بالعربية
     */
    public function getTypeNameAttribute()
    {
        $types = self::getTypes();
        return $types[$this->depart_type] ?? $this->depart_type;
    }

    /**
     * المسار الكامل للقسم (مثلاً: قسم > شعبة > وحدة)
     */
    public function getFullPathAttribute()
    {
        $path = [$this->depart_title];
        $current = $this;
        while ($current->parent) {
            $current = $current->parent;
            array_unshift($path, $current->depart_title);
        }
        return implode(' > ', $path);
    }
}
