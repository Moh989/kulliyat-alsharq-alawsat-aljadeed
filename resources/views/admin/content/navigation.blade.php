<nav class="meuc-content-tabs" aria-label="إدارة محتوى الموقع">
@php($contentNavItems = collect(\App\Support\AdminNavigation::groups(auth('admin')->user()->user_type, auth('admin')->user()->depart_id))->pluck('items')->flatten(1)->keyBy('route'))
@foreach(['admin_content'=>'نظرة عامة','admin_content_home'=>'الصفحة الرئيسية','admin_content_why_slider'=>'سلايدر لماذا كليتنا','admin_content_links'=>'الروابط المهمة','admin_department_sliders'=>'سلايدرات الأقسام','admin_ministry_resources'=>'المواد والوثائق','admin_content_bindings'=>'ربط الصفحات','admin_content_directory'=>'أبواب الدليل','admin_content_contact'=>'الاتصال والفوتر','admin_content_chat'=>'الجات بوت','admin_ministry_statistics'=>'الإحصاءات','admin_ministry_feedback'=>'المراسلات'] as $route=>$label)
@if(!$contentNavItems->has($route))@continue @endif
@php($contentTabActive = \App\Support\AdminNavigation::active($contentNavItems[$route]))
<a class="{{ $contentTabActive ? 'active' : '' }}" @if($contentTabActive) aria-current="page" @endif href="{{ route($route) }}">{{ $label }}</a>
@endforeach
</nav>
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>راجع الحقول التالية قبل الحفظ:</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
