@extends('admin.layout.app')
@section('heading',$item->exists?'تعديل مادة مؤسسية':'إضافة مادة مؤسسية')
@section('button')<a class="btn btn-primary" href="{{ route('admin_ministry_resources') }}">عرض المواد</a>@endsection
@section('main_content')
@php $isOrganization=\App\Support\ResourceDocuments::organization($item); @endphp
@include('admin.editorial.navigation')
@if($bindings)<div class="alert alert-info">هذه المادة تغذي: @foreach($bindings as $binding)<strong>{{ ['about'=>'صفحة عن الكلية','admissions'=>'صفحة القبول والتسجيل','organization'=>'الهيكل التنظيمي في الرئيسية والفوتر'][$binding] }}</strong> @endforeach. يظهر تعديلها مباشرة في الصفحات المرتبطة. <a href="{{ route('admin_content_bindings') }}">تغيير الربط</a></div>@endif
@if($item->exists)<div class="meuc-content-shortcuts mb-3"><a class="btn btn-outline-primary" href="{{ route('admin_editorial_request_create',['resource',$item->id]) }}">طلب تعديل</a>@if(\App\Support\Editorial::reviewer())<a class="btn btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>'resource','entity_id'=>$item->id]) }}">عرض التعديلات</a>@endif</div>@endif
<form method="post" enctype="multipart/form-data" data-resource-editor action="{{ $item->exists?route('admin_ministry_resource_update',$item):route('admin_ministry_resource_store') }}">@csrf
<div class="card"><div class="card-body"><h2 class="h5">التعريف بالمادة</h2><div class="row">
<div class="col-12 col-lg-6 mb-3"><label for="kind">نوع المحتوى</label><select class="form-control" id="kind" name="kind">@foreach($kinds as $key=>$label)<option value="{{ $key }}" @selected(old('kind',$item->kind)===$key)>{{ $label[0] }}</option>@endforeach</select></div>
<div class="col-12 col-lg-6 mb-3"><label for="status">حالة النشر</label><select class="form-control" id="status" name="status">@foreach(['draft'=>'مسودة','published'=>'منشور','archived'=>'مؤرشف'] as $key=>$label)<option value="{{ $key }}" @selected(old('status',$item->status)===$key)>{{ $label }}</option>@endforeach</select></div>
@foreach(['ar'=>'العنوان بالعربية','en'=>'العنوان بالإنكليزية'] as $lang=>$label)<div class="col-12 col-lg-6 mb-3"><label for="title-{{ $lang }}">{{ $label }} *</label><input class="form-control" id="title-{{ $lang }}" name="title_{{ $lang }}" required maxlength="250" dir="{{ $lang==='en'?'ltr':'rtl' }}" value="{{ old('title_'.$lang,$item->{'title_'.$lang}) }}"></div>@endforeach
<div class="col-12 col-lg-4 mb-3"><label for="resource-department">القسم</label><select class="form-control" id="resource-department" name="department_id"><option value="">الكلية / غير مخصص لقسم</option>@foreach($departs as $depart)<option value="{{ $depart->id }}" @selected(old('department_id',$item->department_id)==$depart->id)>{{ $depart->depart_title }}</option>@endforeach</select></div>
<div class="col-12 col-lg-4 mb-3"><label for="resource-year">العام أو السنة</label><input class="form-control" id="resource-year" name="academic_year" dir="ltr" placeholder="2026-2027 أو 2026" value="{{ old('academic_year',$item->academic_year) }}"></div>
<div class="col-12 col-lg-4 mb-3"><label for="resource-date">تاريخ النشر الأصلي</label><input class="form-control" type="date" id="resource-date" name="published_at" value="{{ old('published_at',$item->published_at?->format('Y-m-d')) }}"></div>
<div class="col-12 col-lg-6 mb-3"><label for="resource-order">ترتيب المادة</label><input class="form-control" type="number" min="0" max="100000" id="resource-order" name="sort_order" value="{{ old('sort_order',$item->sort_order??0) }}"><small>الرقم الأصغر يظهر أولاً في الباب. بطاقات الرئيسية تُرتب من تبويب الروابط المهمة.</small></div>
<div class="col-12 col-lg-6 mb-3 d-flex flex-column justify-content-center">@if(\App\Support\ImportantLinks::configured())<input type="hidden" name="show_on_home" value="{{ (int)$item->show_on_home }}"><p class="mb-1">تخصيص بطاقة هذه المادة في الرئيسية</p>@if(auth('admin')->user()->user_type==='admin')<a href="{{ route('admin_content_links') }}">إدارة الروابط المهمة</a>@else<small>يدير مدير الموقع بطاقات الروابط المهمة من التبويب الخاص بها.</small>@endif @else<label class="meuc-checkbox"><input type="hidden" name="show_on_home" value="0"><input type="checkbox" name="show_on_home" value="1" @checked(old('show_on_home',$item->show_on_home))> إظهار رابط هذه المادة ضمن «روابط مهمة» في الرئيسية</label>@if(auth('admin')->user()->user_type==='admin')<a href="{{ route('admin_content_links') }}">تخصيص الروابط المهمة وترتيبها</a>@endif @endif</div>
</div></div></div>
<div class="card"><div class="card-body"><h2 class="h5">الصورة والملف المرافق</h2><div class="row">
<div class="col-12 col-lg-6 mb-3">@if($item->image)<img class="meuc-edit-image" src="{{ asset($item->image) }}" alt="الصورة الحالية"><label class="meuc-checkbox mt-2"><input type="checkbox" name="remove_image" value="1"> إزالة الصورة من المادة</label>@endif<label for="resource-image">{{ $item->kind==='faculty'?'صورة التدريسي':'الصورة الرئيسية' }} — JPG أو PNG أو WebP حتى5 ميغابايت</label><input class="form-control" type="file" id="resource-image" name="image" accept="image/jpeg,image/png,image/webp"></div>
@unless($isOrganization)<div class="col-12 col-lg-6 mb-3"><label for="resource-document">ملف مرافق حتى32 ميغابايت</label><input class="form-control" type="file" id="resource-document" name="document" accept=".pdf,.docx,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.webp">@if($item->document)<a class="btn btn-outline-primary mt-3" href="{{ route('admin_ministry_resource_document',$item) }}">تنزيل الملف الحالي</a><label class="meuc-checkbox mt-2"><input type="checkbox" name="remove_document" value="1"> إزالة الملف المرافق</label>@endif</div>@endunless
</div></div></div>
@if($isOrganization)
<section class="card" id="organization-documents"><div class="card-body"><h2 class="h5">ملفات الهيكل التنظيمي حسب اللغة</h2><p>تعرض النسخة العربية للزائر باللغة العربية والنسخة الإنكليزية للزائر باللغة الإنكليزية. ارفع PDF أو صورة JPG أو PNG أو WebP واضحة، حتى32 ميغابايت لكل ملف. ترك حقل الرفع فارغاً يبقي الملف الحالي محفوظاً.</p><div class="row">
@foreach(['ar'=>'الهيكل التنظيمي بالعربي','en'=>'الهيكل التنظيمي بالإنكليزي'] as $lang=>$label)
@php $field=$lang==='ar'?'document':'document_en'; @endphp
<div class="col-12 col-lg-6 mb-3"><label for="resource-{{ $field==='document'?'document':'document-en' }}"><strong>{{ $label }}</strong></label><input class="form-control" type="file" id="resource-{{ $field==='document'?'document':'document-en' }}" name="{{ $field }}" accept=".pdf,.jpg,.jpeg,.png,.webp">
@if(\App\Support\ResourceDocuments::path($item,$lang))<p class="text-success mt-2 mb-2">الملف الحالي محفوظ</p><a class="btn btn-outline-primary" href="{{ route('admin_ministry_resource_document',[$item,'lang'=>$lang]) }}">تحميل الملف {{ $lang==='ar'?'العربي':'الإنكليزي' }} الحالي</a><label class="meuc-checkbox mt-3"><input type="checkbox" name="remove_{{ $field }}" value="1" @checked(old('remove_'.$field))> إزالة النسخة {{ $lang==='ar'?'العربية':'الإنكليزية' }} فقط</label>
@else<p class="text-muted mt-2">لم يُرفع ملف لهذه اللغة بعد. لن تُعرض نسخة اللغة الأخرى بدلاً منه.</p>@endif
@if($item->exists&&$item->status==='published')<a class="btn btn-link mt-2" href="{{ route('institution_resource',[$item->slug,'lang'=>$lang]) }}" target="_blank" rel="noopener">معاينة العرض {{ $lang==='ar'?'العربي':'الإنكليزي' }}</a>@endif
</div>
@endforeach
</div></div></section>
@endif
<div class="card"><div class="card-body"><h2 class="h5">المحتوى</h2><p>استعمل أدوات التنسيق لإضافة الفقرات والجداول والروابط والصور. النصوص بالعربية والإنكليزية تحفظ معاً.</p><div class="row">
@foreach(['ar'=>'المحتوى العربي','en'=>'المحتوى الإنكليزي'] as $lang=>$label)<div class="col-12 col-xl-6 mb-3"><label for="body-{{ $lang }}">{{ $label }}</label><textarea class="form-control" data-content-editor data-editor-language="{{ $lang }}" id="body-{{ $lang }}" name="body_{{ $lang }}" rows="10">{{ old('body_'.$lang,$item->{'body_'.$lang}) }}</textarea></div>@endforeach
</div></div></div>
<section class="card" data-fees-editor @if(old('kind',$item->kind)!=='admissions') hidden @endif><div class="card-body"><h2 class="h5">جدول الأجور وحدود القبول</h2><label class="meuc-checkbox"><input type="hidden" name="manage_fees" value="0"><input type="checkbox" name="manage_fees" value="1" data-manage-fees @checked(old('manage_fees',count($fees)>0))> إدارة جدول الأجور بخانات منظمة</label><p>عند التفعيل يُحدّث جدول الأجور داخل المحتوى باللغتين من الخانات التالية. يمكن إضافة قسم أو إزالته. إلغاء التفعيل يتيح تحرير الجدول مباشرة من محرر المحتوى.</p>
@php $feeValues=old('fees',$fees?:[[]]);if(!is_array($feeValues))$feeValues=$fees?:[[]]; @endphp
<div data-fee-rows>@foreach($feeValues as $index=>$fee)@include('admin.ministry.fee-row')@endforeach</div>
<button class="btn btn-outline-primary" type="button" data-add-fee>إضافة قسم إلى الجدول</button>
<template data-fee-template>@include('admin.ministry.fee-row',['index'=>'__INDEX__','fee'=>[]])</template>
</div></section>
<div class="card"><div class="card-body"><h2 class="h5">المصدر والروابط</h2><label for="source-url">المصدر الرسمي من موقع الكلية</label><input class="form-control mb-3" type="url" id="source-url" name="source_url" dir="ltr" value="{{ old('source_url',$item->source_url) }}"><small class="d-block mb-3">يلزم رابط من meuc.edu.iq أو نطاقه الفرعي عند النشر.</small><label for="external-url">رابط البوابة أو الوثيقة أو المؤسسة المرتبطة</label><input class="form-control" type="url" id="external-url" name="external_url" dir="ltr" value="{{ old('external_url',$item->external_url) }}"></div></div>
<details class="card" @if($item->kind==='faculty') open @endif><summary class="card-header">البيانات الأكاديمية والوصفية</summary><div class="card-body"><p>أدخل الحقول المناسبة للمادة فقط. تبقى بيانات الاستيراد الأخرى محفوظة.</p><div class="row">
@php $facultyAccounts=$item->exists&&$item->kind==='faculty'?\App\Support\FacultyProfiles::content($item)['accounts']:[]; @endphp
@foreach($metadataFields as $key=>$label)
@php $isNetwork=array_key_exists($key,\App\Support\FacultyProfiles::NETWORKS);$default=array_key_exists($key,$item->metadata??[])?$item->metadata[$key]:($facultyAccounts[$key]['url']??''); @endphp
<div class="col-12 col-lg-6 mb-3" @if($isNetwork) data-faculty-field @if($item->kind!=='faculty') hidden @endif @endif>
<label for="metadata-{{ $key }}">{{ $label[0] }}</label><input class="form-control" type="{{ $isNetwork?'url':'text' }}" @if($isNetwork) dir="ltr" @disabled($item->kind!=='faculty') @endif id="metadata-{{ $key }}" name="metadata[{{ $key }}]" maxlength="1000" value="{{ old('metadata.'.$key,$default) }}">
@if($isNetwork)<small>أدخل رابط الحساب الشخصي الصحيح. إفراغ الحقل يخفي هذا الحساب من البروفايل، حتى لو كان موجوداً ضمن النص القديم.</small>@endif
</div>
@endforeach
</div></div></details>
<div class="card"><div class="card-body"><label class="meuc-checkbox"><input type="checkbox" name="reviewed" value="1" @checked(old('reviewed',$item->reviewed_at!==null))> راجعت المصدر وصحة المعلومات والصياغة والترجمة. يلزم التأكيد للنشر.</label><div class="meuc-content-shortcuts mt-3"><button class="btn btn-primary" type="submit">حفظ المادة</button>@if($item->exists&&$item->status==='published')<a class="btn btn-outline-primary" href="{{ route('institution_resource',$item->slug) }}" target="_blank" rel="noopener">معاينة المادة المنشورة</a>@endif</div></div></div>
</form>
@endsection
