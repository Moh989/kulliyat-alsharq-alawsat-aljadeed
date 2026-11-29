<?php
namespace App\Support;

use App\Models\{Admin,Post,dynamicPages,InstitutionalResource};
use Illuminate\Database\Eloquent\Model;

final class Editorial
{
    public const ROLES=['admin'=>'مدير الموقع','publisher'=>'ناشر','auditor'=>'مدقق'];
    public const TYPES=['post'=>Post::class,'page'=>dynamicPages::class,'resource'=>InstitutionalResource::class];
    public const TYPE_LABELS=['post'=>'خبر / منشور','page'=>'صفحة ديناميكية','resource'=>'محتوى مؤسسي'];
    public static function reviewer(?Admin $admin=null): bool{return in_array(($admin??auth('admin')->user())?->user_type,['admin','auditor'],true);}
    public static function publisher(): bool{return auth('admin')->user()?->user_type==='publisher';}
    public static function type(Model $model): string{return array_search(get_class($model),self::TYPES,true)?:$model->getTable();}
    public static function title(Model $model): string
    {
        $fallback=(self::auditTypes()[self::type($model)]??'محتوى الموقع').' #'.$model->getKey();
        return mb_substr((string)($model->post_title??$model->page_title??$model->title_ar??$model->depart_title??$model->file_title??$model->name??$model->video_title??$model->album_name??$model->caption??$model->question??$model->sub_category_name??$model->category_name??$fallback),0,500);
    }
    public static function auditTypes(): array
    {
        return self::TYPE_LABELS+['page_links'=>'ترتيب روابط الصفحات','site_content'=>'محتوى الرئيسية والسلايدر','pages'=>'الصفحات الأساسية','settings'=>'نصوص وإعدادات الموقع','departs'=>'الأقسام','upload_centers'=>'مكتبة الملفات','videos'=>'مكتبة الفيديو','albums'=>'ألبومات الصور','photos'=>'الصور','top_students'=>'الطلبة الأوائل','graduates'=>'الخريجون','categories'=>'التصنيفات الرئيسية','sub_categories'=>'تصنيفات الأخبار','faqs'=>'الأسئلة الشائعة','infographs'=>'الإنفوغرافيك','institutional_statistics'=>'الإحصاءات السنوية'];
    }
    public static function owner(Model $model): int{return (int)($model instanceof InstitutionalResource?$model->editorial_owner_id:$model->admin_id);}
    public static function own(Model $model): bool{return self::owner($model)===(int)auth('admin')->id();}
    public static function editable(Model $model): bool
    {
        if(self::reviewer())return true;
        return self::publisher()&&self::own($model)&&$model instanceof InstitutionalResource&&!$model->editorial_locked_at&&$model->status==='draft';
    }
    public static function resolve(string $type,int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]),404);return self::TYPES[$type]::findOrFail($id);
    }
    public static function fields(string $type): array
    {
        return match($type){
            'post'=>['post_title'=>'العنوان بالعربية','post_title_en'=>'العنوان بالإنكليزية','post_detail'=>'المحتوى بالعربية','post_detail_en'=>'المحتوى بالإنكليزية'],
            'page'=>['page_title'=>'عنوان الصفحة بالعربية','page_title_en'=>'عنوان الصفحة بالإنكليزية','page_detail'=>'محتوى الصفحة بالعربية','page_detail_en'=>'محتوى الصفحة بالإنكليزية'],
            'resource'=>['title_ar'=>'العنوان بالعربية','title_en'=>'العنوان بالإنكليزية','body_ar'=>'المحتوى بالعربية','body_en'=>'المحتوى بالإنكليزية'],
            default=>[],
        };
    }
    public static function fileFields(string $type): array
    {
        return match($type){'post'=>['post_photo'=>'الصورة الرئيسية','attachment'=>'المرفق'],'page'=>['page_photo'=>'الصورة الرئيسية بالعربية','page_photo_en'=>'الصورة الرئيسية بالإنكليزية','page_icon'=>'أيقونة الصفحة'],'resource'=>['image'=>'صورة الغلاف','document'=>'المرفق / الملف العربي','document_en'=>'الملف الإنكليزي'],default=>[]};
    }
    public static function editUrl(Model $model): string
    {
        if($model instanceof InstitutionalResource&&$model->kind==='faculty')return route('admin_faculty_edit',$model->id);
        return match(self::type($model)){'post'=>route('admin_post_edit',$model->id),'page'=>route('admin_dynamicPages_edit',$model->id),'resource'=>route('admin_ministry_resource_edit',$model->id),default=>route('admin_editorial')};
    }
}
