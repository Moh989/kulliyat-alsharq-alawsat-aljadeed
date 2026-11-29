<?php

namespace App\Support;

use App\Models\Depart;
use Illuminate\Support\Facades\{File, Storage};
use Illuminate\Validation\ValidationException;

final class DepartmentSlider
{
    public static function path(int $departmentId): string
    {
        if ($departmentId < 1) throw new \InvalidArgumentException('Invalid department ID.');
        return Storage::disk('local')->path('meuc-department-sliders/'.$departmentId.'.json');
    }

    public static function image(Depart $department): string
    {
        return HomeDepartments::item(HomeDepartments::load(),$department->id)['image'] ?: CampusPhoto::path();
    }

    public static function defaults(Depart $department): array
    {
        $academic = $department->depart_category === 'educational';
        $settings = array_replace(HomeSlider::defaults()['settings'],[
            'include_news'=>false, 'effect'=>'fade', 'mouse_effect'=>false, 'glyphs'=>false,
            'height'=>560, 'mobile_height'=>600, 'ken_burns'=>false,
        ]);
        $slide = array_replace(HomeSlider::emptySlide(),[
            'id'=>'department-intro', 'image'=>self::image($department),
            'eyebrow_ar'=>$academic ? 'الأقسام الأكاديمية' : 'تشكيلات الكلية',
            'eyebrow_en'=>$academic ? 'ACADEMIC DEPARTMENT' : 'COLLEGE ADMINISTRATION',
            'title_ar'=>$department->depart_title, 'title_en'=>$department->depart_title_en ?: $department->depart_title,
            'button_ar'=>'تعرّف على القسم', 'button_en'=>'About the department', 'button_url'=>'#department-overview',
        ]);
        return ['settings'=>$settings,'slides'=>[$slide]];
    }

    public static function load(Depart $department): array
    {
        $defaults = self::defaults($department);
        $path = self::path($department->id);
        $data = is_readable($path) ? json_decode(File::get($path),true) : null;
        if (!is_array($data) || !is_array($data['slides'] ?? null)) return $defaults;
        return ['settings'=>array_replace($defaults['settings'],$data['settings'] ?? []),
            'slides'=>array_map(fn($slide)=>array_replace(HomeSlider::emptySlide(),$slide),$data['slides'])];
    }

    public static function revision(int $departmentId): string
    {
        $path = self::path($departmentId);
        return hash('sha256',is_readable($path) ? File::get($path) : 'initial-department-'.$departmentId);
    }

    public static function change(Depart $department, callable $change, ?string $revision): void
    {
        $path = self::path($department->id);
        File::ensureDirectoryExists(dirname($path));
        $lock = fopen(dirname($path).'/'.$department->id.'.lock','c');
        if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('تعذّر قفل إعدادات سلايدر القسم.');
        try {
            if ($revision !== null && !hash_equals(self::revision($department->id),$revision)) throw ValidationException::withMessages(['revision'=>'تغيّر سلايدر هذا القسم من نافذة أخرى. حدّث الصفحة ثم أعد المحاولة.']);
            $data = $change(self::load($department));
            File::replace($path,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
        } finally { flock($lock,LOCK_UN);fclose($lock); }
    }
}
