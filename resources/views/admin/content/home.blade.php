@extends('admin.layout.app')
@section('heading','التحكم بالصفحة الرئيسية')
@section('main_content')
@if(auth('admin')->user()->user_type==='admin')@include('admin.content.navigation')@else @include('admin.editorial.navigation')@endif
@if(auth('admin')->user()->user_type==='admin')
<div class="meuc-content-shortcuts mb-3"><a class="btn btn-outline-primary" href="{{ route('admin_home_slider') }}">استوديو السلايدر</a><a class="btn btn-outline-primary" href="{{ route('admin_home_departments') }}">استوديو الأقسام</a><a class="btn btn-outline-primary" href="{{ route('admin_setting') }}#official-counter-values">العدادات</a><a class="btn btn-outline-primary" href="{{ route('admin_content_links') }}">روابط الرئيسية</a><a class="btn btn-outline-primary" href="{{ route('admin_setting') }}#home-video-settings">الفيديو الرئيسي</a></div>
<div class="card"><div class="card-body"><h2 class="h5">ترتيب الأقسام وعناوينها وظهورها</h2><p>استعمل السهمين لرفع القسم أو تنزيله. إخفاء القسم يحفظ محتواه وإعداداته. يبقى الفوتر في نهاية الموقع.</p>
<form method="post" action="{{ route('admin_content_home_save') }}">@csrf
@include('admin.content.layout-rows',['rows'=>$blocks,'isHome'=>true])
<button class="btn btn-primary mt-3">حفظ ترتيب الرئيسية وعناوينها</button></form></div></div>
@endif
<form method="post" action="{{ route('admin_content_copy_save') }}">@csrf
<div class="card"><div class="card-body"><h2 class="h5">نبذة «عن الكلية» في الرئيسية</h2><p>هذه النبذة المختصرة تظهر فوق الفيديو. الصفحة التعريفية الكاملة تُدار من «ربط الصفحات».</p><div class="row">
@foreach(['home_mission'=>'النبذة بالعربية','home_mission_en'=>'النبذة بالإنكليزية'] as $field=>$label)<div class="col-12 col-xl-6 mb-3"><label for="copy-{{ $field }}">{{ $label }}</label><textarea class="form-control" data-content-editor data-editor-language="{{ str_ends_with($field,'_en')?'en':'ar' }}" id="copy-{{ $field }}" name="{{ $field }}" rows="8">{{ old($field,$setting->$field) }}</textarea></div>@endforeach
</div></div></div>
<div class="card" id="why-college-copy"><div class="card-body"><h2 class="h5">لماذا كليتنا؟</h2>@if(auth('admin')->user()->user_type==='admin')<p><a class="btn btn-sm btn-outline-primary" href="{{ route('admin_content_why_slider') }}">إدارة صور سلايدر لماذا كليتنا</a></p>@endif<div class="row">
@foreach(['ranking_overview_text'=>'المحتوى بالعربية','ranking_overview_text_en'=>'المحتوى بالإنكليزية'] as $field=>$label)<div class="col-12 col-xl-6 mb-3"><label for="copy-{{ $field }}">{{ $label }}</label><textarea class="form-control" data-content-editor data-editor-language="{{ str_ends_with($field,'_en')?'en':'ar' }}" id="copy-{{ $field }}" name="{{ $field }}" rows="8">{{ old($field,$setting->$field) }}</textarea></div>@endforeach
</div><a href="{{ route('admin_setting') }}#campus-photo-settings">تغيير صورة الحرم الجامعي</a></div></div>
@php $headings=json_decode((string)$setting->home_ranking_titles,true)??[]; @endphp
<div class="card"><div class="card-body"><h2 class="h5">بطاقات «أرقام عن الكلية»</h2><p>عدّل النص والعنوان لكل بطاقة. إفراغ المحتوى في اللغتين يخفي البطاقة.</p>
@foreach(['global'=>'البطاقة الأولى','arabian'=>'البطاقة الثانية','local'=>'البطاقة الثالثة'] as $key=>$card)
<fieldset class="meuc-copy-card"><legend class="h6">{{ $card }}</legend><div class="row">
@foreach(['ar'=>'العربية','en'=>'الإنكليزية'] as $lang=>$label)
@php $field='ranking_'.$key.($lang==='en'?'_en':''); @endphp
<div class="col-12 col-xl-6 mb-3"><label for="card-{{ $key }}-{{ $lang }}">العنوان — {{ $label }}</label><input class="form-control mb-2" id="card-{{ $key }}-{{ $lang }}" name="titles[{{ $lang }}][{{ $key }}]" dir="{{ $lang==='en'?'ltr':'rtl' }}" required maxlength="200" value="{{ old('titles.'.$lang.'.'.$key,$headings[$lang][$key]??$card) }}"><label for="copy-{{ $field }}">المحتوى — {{ $label }}</label><textarea class="form-control" id="copy-{{ $field }}" data-content-editor data-editor-language="{{ $lang }}" name="{{ $field }}" rows="6">{{ old($field,$setting->$field) }}</textarea></div>
@endforeach
</div></fieldset>
@endforeach
<button class="btn btn-primary">حفظ محتوى الرئيسية</button></div></div>
</form>
@endsection
