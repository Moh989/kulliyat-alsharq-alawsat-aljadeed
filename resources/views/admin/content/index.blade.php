@extends('admin.layout.app')
@section('heading','إدارة محتوى الموقع')
@section('button')<a class="btn btn-primary" target="_blank" rel="noopener" href="{{ route('home') }}">معاينة الموقع</a>@endsection
@section('main_content')
@include('admin.content.navigation')
<div class="meuc-content-summary">
@foreach([['مواد منشورة',$published],['مسودات',$drafts],['مراسلات بحاجة إلى متابعة',$messages]] as $box)<div><small>{{ $box[0] }}</small><strong>{{ $box[1] }}</strong></div>@endforeach
</div>
<div class="meuc-control-grid mb-4">
<a class="meuc-control-card" href="{{ route('admin_faculty') }}"><i class="fas fa-user-graduate" aria-hidden="true"></i><h2>إدارة البروفايل الأكاديمي</h2><p>التدريسيون، المحتوى، روابط التواصل، الحسابات البحثية والبحوث والمنشورات.</p></a>
@foreach([
['admin_content_why_slider','fa-camera-retro','سلايدر لماذا كليتنا','صور مستقلة مع ترتيب وإظهار ونصوص عربية وإنكليزية وتبديل هادئ.'],
['admin_content_home','fa-home','محتوى الرئيسية','ترتيب الأقسام، العناوين، النبذة، لماذا كليتنا وبطاقات الأرقام.'],
['admin_content_links','fa-link','الروابط المهمة','إضافة الروابط، اختيار الصفحات، العناوين باللغتين، الأيقونات، الترتيب والظهور.'],
['admin_home_slider','fa-images','استوديو السلايدر','الصور والنصوص والحركات والروابط والموضع على الهاتف والحاسبة.'],
['admin_department_sliders','fa-photo-video','سلايدرات الأقسام','سلايدر مستقل لكل قسم مع الصور والنصوص والروابط والترتيب وإعدادات العرض.'],
['admin_home_departments','fa-university','أقسام الرئيسية','ترتيب بطاقات الأقسام وصورها وظهورها.'],
['admin_content_bindings','fa-link','عن الكلية والقبول والهيكل','اختيار المادة التي تغذي كل صفحة وتعديلها من مكان واحد.'],
['admin_content_contact','fa-address-book','الاتصال والفوتر','العناوين والبريد والهاتف والحسابات الاجتماعية ونص الفوتر.'],
['admin_content_chat','fa-comments','الجات بوت','تشغيل أو تعطيل دردشة الكلية في الموقع.'],
['admin_ministry','fa-clipboard-check','متابعة متطلبات الوزارة','حالات التنفيذ والوثائق وأدلة التحقق الخاصة.']
] as $card)<a class="meuc-control-card" href="{{ route($card[0]) }}"><i class="fas {{ $card[1] }}" aria-hidden="true"></i><h2>{{ $card[2] }}</h2><p>{{ $card[3] }}</p></a>@endforeach
</div>
<div class="card"><div class="card-body"><h2 class="h5">الأخبار والوسائط والطلبة</h2><div class="meuc-content-shortcuts">
@foreach(['admin_post_show'=>'الأخبار والإعلانات','admin_sub_category_show'=>'تصنيفات الأخبار','admin_video_show'=>'مكتبة الفيديو','admin_album_show'=>'ألبومات الصور','admin_photo_show'=>'الصور','admin_top_student_show'=>'الطلبة الأوائل','admin_graduate_show'=>'الخريجون','admin_faq_show'=>'الأسئلة الشائعة','admin_depart_show'=>'الأقسام وتشكيلاتها'] as $route=>$label)<a class="btn btn-outline-primary" href="{{ route($route) }}">{{ $label }}</a>@endforeach
<a class="btn btn-outline-primary" href="{{ route('admin_setting') }}#official-counter-values">قيم العدادات ومصدرها</a><a class="btn btn-outline-primary" href="{{ route('admin_setting') }}#campus-photo-settings">صورة الحرم الجامعي</a><a class="btn btn-outline-primary" href="{{ route('admin_setting') }}#home-video-settings">فيديو عن الكلية</a>
<a class="btn btn-outline-primary" href="{{ route('admin_dynamicPages_show') }}">الصفحات الديناميكية وتبعيتها</a>
</div></div></div>
<h2 class="h4 mt-4 mb-3">المحتوى المؤسسي حسب الباب</h2>
<div class="meuc-control-grid">
@foreach($sections as $slug=>$definition)
@php $count=$slug==='statistics'?$statisticCount:collect($definition[2])->sum(fn($kind)=>$counts[$kind]??0); @endphp
<div class="meuc-control-card"><span class="meuc-control-count">{{ $count }}</span><h2>{{ $definition[0] }}</h2>
@if($slug==='statistics')<a class="btn btn-primary" href="{{ route('admin_ministry_statistics') }}">إدارة سجلات الأعوام</a>
@else<div class="meuc-content-shortcuts"><a class="btn btn-primary" href="{{ $slug==='faculty'?route('admin_faculty'):route('admin_ministry_resources',['section'=>$slug]) }}">عرض وتعديل</a><a class="btn btn-outline-primary" href="{{ $slug==='faculty'?route('admin_faculty_create'):route('admin_ministry_resource_create',['kind'=>$definition[2][0]]) }}">إضافة</a></div>@endif
</div>
@endforeach
</div>
@endsection
