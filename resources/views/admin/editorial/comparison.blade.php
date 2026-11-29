@php
    $labels=array_merge(\App\Support\Editorial::fields($type),['post_photo'=>'الصورة الرئيسية','page_photo'=>'الصورة الرئيسية','page_icon'=>'الأيقونة','image'=>'صورة الغلاف','document'=>'المرفق / الملف العربي','document_en'=>'الملف الإنكليزي','attachment'=>'المرفق','attachment_name'=>'اسم المرفق','_tags'=>'الوسوم','department_id'=>'القسم','depart_id'=>'القسم','language_id'=>'لغة المحتوى','sub_category_id'=>'التصنيف','status'=>'حالة النشر','reviewed_at'=>'تاريخ المراجعة','published_at'=>'تاريخ النشر','academic_year'=>'العام الدراسي','show_on_home'=>'ظهور الرابط في الرئيسية','sort_order'=>'ترتيب العرض','metadata'=>'البيانات التفصيلية','is_share'=>'أزرار المشاركة','is_event'=>'ظهور في الأحداث','is_slider'=>'ظهور في السلايدر','event_time'=>'موعد الحدث','admin_id'=>'صاحب المحتوى','editorial_owner_id'=>'صاحب المحتوى','depart_title'=>'اسم القسم','depart_title_en'=>'اسم القسم بالإنكليزية','page_mission'=>'نبذة القسم','page_mission_en'=>'نبذة القسم بالإنكليزية','file_title'=>'عنوان الملف','file_upload'=>'الملف','file_icon'=>'أيقونة الملف','created_at'=>'تاريخ الإنشاء']);
    $keys=$onlyFields??array_values(array_filter(array_unique(array_merge(array_keys($before??[]),array_keys($after??[]))),fn($key)=>!in_array($key,['_assets','id','author_id','admin_id','editorial_owner_id','created_at'])&&($before[$key]??null)!==($after[$key]??null)));
@endphp
@php $labels=array_merge($labels,['chat_settings'=>'تشغيل الجات بوت','important_links'=>'الروابط المهمة في الرئيسية','home_layout'=>'ترتيب الرئيسية وعناوينها','page_bindings'=>'ربط الصفحات','content_directory'=>'أبواب الدليل','contact_details'=>'الاتصال والفوتر','home_slider'=>'السلايدر','department_slider'=>'سلايدر القسم','home_departments'=>'أقسام الرئيسية','counter_visibility'=>'ظهور العدادات','home_video'=>'الفيديو الرئيسي','campus_photo'=>'صورة الحرم الجامعي']); @endphp
@forelse($keys as $key)
<div class="card"><div class="card-body"><h2 class="h5">{{ $labels[$key]??'بيانات المحتوى — '.$key }}</h2><div class="meuc-audit-grid">
@foreach(['before'=>'قبل التعديل','after'=>isset($change)?'التعديل المقترح':'بعد التعديل'] as $side=>$sideLabel)
@php $snapshot=$side==='before'?($before??[]):($after??[]);$value=$snapshot[$key]??null;if($key==='metadata'&&is_string($value))$value=json_decode($value,true)??$value; @endphp
<section class="meuc-audit-value"><h3 class="h6">{{ $sideLabel }}</h3>
@if($value===null)<p class="text-muted">غير متوفر</p>
@elseif(array_key_exists($key,\App\Support\Editorial::fileFields($type)))
@php
 $asset=$snapshot['_assets'][$value]??null;
 $index=array_search($value,array_keys($snapshot['_assets']??[]),true);
 $fileUrl=$asset?(isset($change)?route('admin_editorial_request_before_file',[$change,$index]):route('admin_editorial_revision_file',[$revision,$side,$index])):null;
@endphp
@if($fileUrl)<a class="btn btn-outline-primary" href="{{ $fileUrl }}">تنزيل {{ $labels[$key]??'الملف' }} {{ $side==='before'?'السابق':'المعتمد' }}</a>@else<p>راجع النسخة المحفوظة ضمن قائمة المرفقات أدناه.</p>@endif
@elseif($key==='metadata'&&is_array($value)&&array_intersect(array_keys($value),array_merge(array_keys(\App\Support\FacultyEditor::DETAILS),['faculty_contacts','faculty_research','faculty_sections'])))
@include('admin.faculty.snapshot',['metadata'=>$value])
@elseif(is_array($value))<pre dir="auto">{{ json_encode($value,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>
@elseif(str_contains((string)$value,'<')&&(str_contains($key,'detail')||str_starts_with($key,'body_')||str_contains($key,'mission')||str_starts_with($key,'ranking_')))
@php
 $html=\App\Support\InstitutionHtml::clean((string)$value);
 foreach(($snapshot['_assets']??[]) as $url=>$file){
  $index=array_search($url,array_keys($snapshot['_assets']),true);
  $fileUrl=isset($change)?route('admin_editorial_request_before_file',[$change,$index,'preview'=>1]):route('admin_editorial_revision_file',[$revision,$side,$index,'preview'=>1]);
  $html=str_replace('"'.e($url).'"','"'.e($fileUrl).'"',$html);
 }
@endphp
<div class="meuc-rich-text meuc-audit-rich" dir="auto">{!! $html !!}</div><details class="mt-2"><summary>عرض النص المحفوظ كاملاً</summary><pre dir="auto">{{ $value }}</pre></details>
@else<p dir="auto" class="meuc-audit-text">{{ $value }}</p>@endif
</section>
@endforeach
</div></div></div>
@empty<p class="text-muted">هذا الطلب يستبدل ملفات فقط، أو لا توجد فروق نصية.</p>@endforelse
