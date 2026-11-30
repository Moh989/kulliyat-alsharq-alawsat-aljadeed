<?php

namespace App\Support;

/** Navigation only; EditorialAccess and each controller remain the permission authority. */
final class AdminNavigation
{
    public static function groups(string $role, ?int $departmentId = null): array
    {
        $admin = ['admin'];
        $reviewers = ['admin', 'auditor'];
        $editors = ['admin', 'auditor', 'publisher'];
        $legacy = ['admin', 'auditor', 'depart', 'media'];
        $item = fn($route, $label, $icon, $roles, $patterns, $keywords = '', $parameters = [], $fragment = '') => compact('route', 'label', 'icon', 'roles', 'patterns', 'keywords', 'parameters', 'fragment');
        $groups = [
            ['key'=>'home', 'label'=>'الصفحة الرئيسية', 'icon'=>'fa-home', 'description'=>'السلايدر والنصوص والروابط ومظهر الرئيسية.', 'items'=>[
                $item('admin_content_home', 'محتوى الرئيسية', 'fa-pen', $reviewers, ['admin_content_home'], 'عن الكلية لماذا كليتنا العداد ترتيب إظهار إخفاء'),
                $item('admin_home_slider', 'سلايدر الرئيسية', 'fa-images', $admin, ['admin_home_slider*'], 'صور شرائح حركة تأثير'),
                $item('admin_content_why_slider', 'سلايدر لماذا كليتنا', 'fa-camera-retro', $admin, ['admin_content_why_slider*'], 'لماذا كليتنا صور الحرم الحياة الجامعية'),
                $item('admin_home_departments', 'عرض الأقسام في الرئيسية', 'fa-university', $admin, ['admin_home_departments*'], 'استوديو الأقسام ترتيب'),
                $item('admin_content_links', 'الروابط المهمة', 'fa-link', $admin, ['admin_content_links*'], 'روابط الرئيسية'),
                $item('admin_content_chat', 'الجات بوت', 'fa-comments', $admin, ['admin_content_chat*'], 'دردشة تشغيل تعطيل محادثة chatbot'),
                $item('admin_setting', 'صورة الحرم الجامعي', 'fa-image', $admin, [], 'عن الكلية campus', [], 'campus-photo-settings'),
            ]],
            ['key'=>'content', 'label'=>'المحتوى والصفحات', 'icon'=>'fa-layer-group', 'description'=>'الأخبار والصفحات والوثائق والقبول.', 'items'=>[
                $item('admin_content', 'مركز المحتوى', 'fa-th-large', $admin, ['admin_content'], 'نظرة عامة'),
                $item('admin_post_show', 'الأخبار والإعلانات', 'fa-newspaper', array_merge($legacy, ['publisher']), ['admin_post_*'], 'نشر بوست خبر'),
                $item('admin_sub_category_show', 'تصنيفات الأخبار', 'fa-tags', $admin, ['admin_sub_category_*'], 'فئات'),
                $item('admin_dynamicPages_show', 'الصفحات الديناميكية', 'fa-copy', array_merge($editors, ['depart','media']), ['admin_dynamicPages_show','admin_dynamicPages_create','admin_dynamicPages_edit','admin_dynamicPages_store','admin_dynamicPages_update'], 'رؤية رسالة تبعية موقع الصفحة'),
                $item('admin_dynamicPages_links', 'ترتيب روابط الصفحات', 'fa-sort-amount-down', $reviewers, ['admin_dynamicPages_links*'], 'ترتيب عربي إنكليزي روابط الأقسام'),
                $item('admin_ministry_resources', 'المواد والوثائق', 'fa-folder-open', $editors, ['admin_ministry_resource*'], 'الهيكل التنظيمي قبول أجور بحوث محتوى مؤسسي ملف pdf'),
                $item('admin_content_bindings', 'ربط الصفحات', 'fa-project-diagram', $admin, ['admin_content_bindings*'], 'الهيكل التنظيمي القبول'),
                $item('admin_content_directory', 'أبواب دليل الموقع', 'fa-book-open', $admin, ['admin_content_directory*'], 'قائمة دليل'),
                $item('admin_page_about', 'صفحة عن الكلية', 'fa-university', $admin, ['admin_page_about*'], 'من نحن'),
                $item('admin_page_faq', 'صفحة الأسئلة الشائعة', 'fa-question-circle', $admin, ['admin_page_faq*']),
                $item('admin_page_contact', 'صفحة اتصل بنا', 'fa-envelope', $admin, ['admin_page_contact*']),
                $item('admin_page_terms', 'التعليمات والشروط', 'fa-file-alt', $admin, ['admin_page_terms*']),
                $item('admin_page_privacy', 'سياسة الخصوصية', 'fa-user-shield', $admin, ['admin_page_privacy*']),
            ]],
            ['key'=>'departments', 'label'=>'الأقسام والتدريسيون', 'icon'=>'fa-university', 'description'=>'محتوى الأقسام وسلايدراتها والبروفايل الأكاديمي.', 'items'=>[
                $item('admin_depart_show', 'إدارة الأقسام', 'fa-sitemap', $reviewers, ['admin_depart_*'], 'أكاديمي إداري تشكيلات'),
                $item('admin_depart_edit', 'محتوى قسمي', 'fa-sitemap', ['depart'], ['admin_depart_*'], 'كلمة القسم', [$departmentId ?? 0]),
                $item('admin_department_sliders', 'سلايدرات الأقسام', 'fa-photo-video', $admin, ['admin_department_slider*'], 'صور شرائح'),
                $item('admin_faculty', 'البروفايل الأكاديمي', 'fa-user-graduate', $editors, ['admin_faculty*'], 'أستاذ استاذ تدريسي بحوث تواصل'),
                $item('admin_ministry_resources', 'المحاضرات الدراسية', 'fa-book-open', $editors, ['admin_ministry_resource*'], 'تدريسي محاضرة ملفات PDF Word PowerPoint', ['kind'=>'lecture']),
            ]],
            ['key'=>'students', 'label'=>'شؤون الطلبة', 'icon'=>'fa-graduation-cap', 'description'=>'الطلبة الأوائل والخريجون.', 'items'=>[
                $item('admin_top_student_show', 'الطلبة الأوائل', 'fa-trophy', $reviewers, ['admin_top_student_*'], 'تصنيفات العام الدراسي القسم'),
                $item('admin_graduate_show', 'الخريجون', 'fa-graduation-cap', $reviewers, ['admin_graduate_*']),
            ]],
            ['key'=>'media', 'label'=>'الوسائط والملفات', 'icon'=>'fa-photo-video', 'description'=>'الفيديو والصور والألبومات ومركز التحميل.', 'items'=>[
                $item('admin_video_show', 'مكتبة الفيديو', 'fa-video', $legacy, ['admin_video_*']),
                $item('admin_album_show', 'ألبومات الصور', 'fa-images', $legacy, ['admin_album_*']),
                $item('admin_photo_show', 'مكتبة الصور', 'fa-camera', $legacy, ['admin_photo_*']),
                $item('admin_uploadCenter_show', 'مركز التحميل', 'fa-cloud-upload-alt', $legacy, ['admin_uploadCenter_*'], 'رفع مرفق ملف'),
            ]],
            ['key'=>'editorial', 'label'=>'النشر والمراجعة', 'icon'=>'fa-clipboard-check', 'description'=>'طلبات التعديل وقرارات المدقق وسجل التغييرات.', 'items'=>[
                $item('admin_editorial', 'مركز النشر والمراجعة', 'fa-clipboard-check', array_merge($editors, ['depart','media']), ['admin_editorial']),
                $item('admin_editorial_requests', $role === 'publisher' ? 'طلباتي ونتائج المراجعة' : 'طلبات التعديل', 'fa-inbox', array_merge($editors, ['depart','media']), ['admin_editorial_request*'], 'مدقق موافقة رفض مرفق'),
                $item('admin_editorial_revisions', 'سجل التعديلات', 'fa-history', array_merge($reviewers, ['depart','media']), ['admin_editorial_revision*'], 'عرض التعديلات قبل بعد تاريخ وقت'),
            ]],
            ['key'=>'settings', 'label'=>'الإعدادات والمتابعة', 'icon'=>'fa-cog', 'description'=>'التواصل والمستخدمون والإحصاءات ومتطلبات الوزارة.', 'items'=>[
                $item('admin_content_contact', 'الاتصال والفوتر', 'fa-address-book', $reviewers, ['admin_content_contact*'], 'هاتف بريد عنوان تواصل اجتماعي'),
                $item('admin_ministry_statistics', 'الأرقام والإحصاءات', 'fa-chart-bar', $admin, ['admin_ministry_statistic*'], 'عداد أرقام الكلية'),
                $item('admin_ministry_feedback', 'المراسلات', 'fa-envelope-open-text', $admin, ['admin_ministry_feedback*'], 'شكاوى طلبات اتصل بنا'),
                $item('admin_faq_show', 'إدارة الأسئلة الشائعة', 'fa-question-circle', $reviewers, ['admin_faq_*']),
                $item('admin_user_show', 'المستخدمون والصلاحيات', 'fa-users-cog', $admin, ['admin_user_*'], 'مدير ناشر مدقق حساب'),
                $item('admin_setting', 'إعدادات الموقع', 'fa-sliders-h', $admin, ['admin_setting*'], 'هوية ألوان شعار'),
                $item('admin_ministry', 'متطلبات الوزارة', 'fa-clipboard-list', $admin, ['admin_ministry'], 'تقييم استمارة دليل'),
            ]],
        ];

        foreach ($groups as &$group) {
            $group['items'] = array_values(array_filter($group['items'], fn($item) => in_array($role, $item['roles'], true)));
        }
        return array_values(array_filter($groups, fn($group) => count($group['items']) > 0));
    }

    public static function active(array $item): bool
    {
        if ($item['route'] === 'admin_ministry_resources') {
            $resource = request()->route('resource');
            $lecture = request('kind') === 'lecture' || request('section') === 'lectures' || ($resource instanceof \App\Models\InstitutionalResource && $resource->kind === 'lecture');
            if ($lecture !== (($item['parameters']['kind'] ?? '') === 'lecture')) return false;
        }
        return count($item['patterns']) > 0 && request()->routeIs(...$item['patterns']);
    }

    public static function url(array $item): string
    {
        return route($item['route'], $item['parameters']).($item['fragment'] ? '#'.$item['fragment'] : '');
    }
}
