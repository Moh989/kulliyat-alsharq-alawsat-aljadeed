<?php

namespace App\Support;

use App\Models\{Depart, InstitutionalResource, Language, Page, UploadCenter, dynamicPages};
use Illuminate\Support\Facades\{File, Schema, Storage};
use Illuminate\Validation\ValidationException;

final class ImportantLinks
{
    public const MAX_LINKS = 60;
    public const ICONS = [
        'link'=>'رابط', 'sitemap'=>'هيكل تنظيمي', 'university'=>'كلية / قسم',
        'graduation-cap'=>'قبول / تخرج', 'user-graduate'=>'طلبة', 'book-open'=>'دليل / كتاب',
        'file-alt'=>'وثيقة', 'file-download'=>'تحميل', 'globe'=>'موقع إلكتروني',
        'laptop'=>'خدمة إلكترونية', 'microscope'=>'بحث علمي', 'calendar-alt'=>'تقويم',
        'clipboard-list'=>'استمارة', 'briefcase'=>'وظائف', 'envelope'=>'بريد',
        'users'=>'مجموعة', 'video'=>'فيديو', 'newspaper'=>'أخبار', 'award'=>'جائزة',
        'question-circle'=>'مساعدة', 'external-link-alt'=>'بوابة خارجية',
    ];

    private static function path(): string
    {
        return Storage::disk('local')->path('meuc-content-links.json');
    }

    public static function configured(): bool
    {
        return is_file(self::path());
    }

    public static function revision(): string
    {
        return hash('sha256', self::configured() ? File::get(self::path()) : 'initial');
    }

    /** Existing content stays linked by ID; archived or deleted content is never exposed. */
    public static function catalog(bool $admin = false): array
    {
        $pages = Schema::hasTable('pages') ? Page::get() : collect();
        $languages = Language::pluck('id', 'short_name');
        $arabic = $pages->firstWhere('language_id', $languages['ar'] ?? 0);
        $english = $pages->firstWhere('language_id', $languages['en'] ?? 0);
        $bindings = SiteContent::bindings();
        $departmentSettings = HomeDepartments::load();
        $departmentsAvailable = $departmentSettings['enabled'] && (SiteContent::home()['about']['enabled'] ?? true)
            && Depart::where('depart_category', 'educational')->get(['id'])->contains(fn ($department) => HomeDepartments::item($departmentSettings, $department->id)['visible']);
        $catalog = [
            'organization'=>['title_ar'=>'الهيكل التنظيمي للكلية', 'title_en'=>'College organizational chart', 'icon'=>'sitemap', 'featured'=>true,
                'description_ar'=>'تعرّف على تشكيلات الكلية وأقسامها وشعبها ووحداتها.', 'description_en'=>'Explore the college structure, departments and units.',
                'available'=>false, 'default'=>true, 'url'=>'', 'group'=>'روابط الموقع'],
            'departments'=>['title_ar'=>'الأقسام الأكاديمية', 'title_en'=>'Academic departments', 'icon'=>'university', 'url'=>'#academic-departments', 'available'=>$departmentsAvailable, 'default'=>true, 'group'=>'روابط الموقع'],
            'admissions'=>['title_ar'=>$arabic?->faq_title ?: 'القبول والتسجيل', 'title_en'=>$english?->faq_title ?: 'Admissions and registration', 'icon'=>'graduation-cap', 'url'=>route('faq'),
                'available_ar'=>$arabic?->faq_status === 'Show', 'available_en'=>$english?->faq_status === 'Show', 'default'=>true, 'group'=>'روابط الموقع'],
            'sis'=>['title_ar'=>'نظام معلومات الطلبة', 'title_en'=>'Student information system', 'icon'=>'user-graduate', 'url'=>route('sis_home'), 'available'=>true, 'default'=>true, 'group'=>'روابط الموقع'],
            'custom'=>['title_ar'=>'رابط مخصص', 'title_en'=>'Custom link', 'icon'=>'link', 'available'=>true, 'default'=>false, 'url'=>'', 'group'=>'روابط الموقع'],
        ];
        $query = InstitutionalResource::query();
        if (!$admin) $query->published();
        foreach ($query->ordered()->get(['id','kind','slug','title_ar','title_en','status','reviewed_at','show_on_home']) as $item) {
            $published = $item->status === 'published' && $item->reviewed_at !== null;
            $isOrganization = ($bindings['organization'] ?? '') === $item->slug;
            $source = ['title_ar'=>$item->title_ar, 'title_en'=>$item->title_en ?: $item->title_ar, 'icon'=>'book-open', 'url'=>route('institution_resource', $item->slug),
                'available'=>$published, 'default'=>(bool)$item->show_on_home && !$isOrganization, 'group'=>'المواد والوثائق', 'status'=>$published ? 'منشور' : 'غير منشور'];
            $catalog['resource:'.$item->id] = $source;
            if ($isOrganization) $catalog['organization'] = array_replace($catalog['organization'], ['url'=>$source['url'], 'available'=>$published]);
        }
        if (Schema::hasTable('dynamic_pages')) foreach (dynamicPages::where('depart_id', 0)->get() as $page) {
            $catalog['page:'.$page->id] = ['title_ar'=>$page->page_title, 'title_en'=>$page->page_title_en ?: $page->page_title,
                'icon'=>'link', 'url'=>route('page_detail',$page->id), 'available'=>true, 'language_id'=>$page->language_id,
                'default'=>(bool)$page->show_on_home, 'group'=>'الصفحات الديناميكية'];
        }
        if (Schema::hasTable('upload_centers')) foreach (UploadCenter::where('depart_id', 0)->get() as $file) {
            $name = (string)$file->file_upload;
            $available = $name !== '' && basename($name) === $name && !str_contains($name, '..') && is_file(public_path('uploads/'.$name));
            $catalog['file:'.$file->id] = ['title_ar'=>$file->file_title, 'title_en'=>$file->file_title_en ?: $file->file_title,
                'icon'=>'file-download', 'url'=>$available ? asset('uploads/'.$name) : '', 'available'=>$available,
                'language_id'=>$file->language_id, 'default'=>(bool)$file->show_on_home, 'open_new_tab'=>true, 'group'=>'مركز التحميل'];
        }
        return $catalog;
    }

    public static function rows(array $catalog): array
    {
        if (self::configured()) return array_values(SiteContent::read('links')['items'] ?? []);
        $rows = [];
        foreach ($catalog as $source=>$item) {
            if (!($item['default'] ?? false)) continue;
            $rows[] = array_replace(self::emptyRow(), array_intersect_key($item, self::emptyRow()), ['id'=>str_replace(':','-',$source), 'source'=>$source]);
        }
        return $rows;
    }

    public static function emptyRow(): array
    {
        return ['id'=>'', 'source'=>'custom', 'title_ar'=>'', 'title_en'=>'', 'description_ar'=>'', 'description_en'=>'',
            'url'=>'', 'url_en'=>'', 'icon'=>'link', 'enabled'=>true, 'featured'=>false, 'open_new_tab'=>false];
    }

    public static function safeUrl($url): bool
    {
        if (!is_string($url) || $url === '' || preg_match('/[\\\\\x00-\x20\x7f]/', $url)) return false;
        if (str_starts_with($url,'#')) return (bool)preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/D', $url);
        if (str_starts_with($url,'/')) return !str_starts_with($url,'//');
        $parts = parse_url($url);
        return filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)
            && !isset($parts['user']) && !isset($parts['pass']);
    }

    public static function visible(bool $english): array
    {
        $catalog = self::catalog();
        $languages = Language::pluck('id', 'short_name');
        $current = $languages[$english ? 'en' : 'ar'] ?? 0;
        $default = Language::where('is_default', 'Yes')->value('id');
        $result = [];
        foreach (self::rows($catalog) as $row) {
            if (!is_array($row) || !($row['enabled'] ?? false)) continue;
            $source = $catalog[$row['source'] ?? ''] ?? null;
            if (!$source || !($source['available_'.($english?'en':'ar')] ?? $source['available'] ?? false)) continue;
            if (isset($source['language_id']) && !in_array((int)$source['language_id'],[(int)$current,(int)$default],true)) continue;
            $url = $row['source'] === 'custom' ? (($english ? ($row['url_en'] ?? '') : '') ?: ($row['url'] ?? '')) : $source['url'];
            if (!self::safeUrl($url)) continue;
            $row = array_replace(self::emptyRow(),$row);
            $row['href'] = $url;
            $row['title'] = $english ? $row['title_en'] : $row['title_ar'];
            $row['description'] = $english ? $row['description_en'] : $row['description_ar'];
            $row['icon'] = array_key_exists($row['icon'],self::ICONS) ? $row['icon'] : 'link';
            $result[] = $row;
        }
        return $result;
    }

    public static function save(array $items, string $revision): void
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock = fopen(Storage::disk('local')->path('meuc-content-links.lock'), 'c');
        if (!$lock || !flock($lock,LOCK_EX)) throw new \RuntimeException('تعذّر حفظ الروابط المهمة.');
        try {
            if (!hash_equals(self::revision(),$revision)) throw ValidationException::withMessages(['revision'=>'تغيّرت الروابط بعد فتح هذه الصفحة. أعد تحميلها قبل الحفظ لحماية التعديلات الأحدث.']);
            SiteContent::write('links',['items'=>array_values($items)]);
        } finally { flock($lock,LOCK_UN);fclose($lock); }
    }
}
