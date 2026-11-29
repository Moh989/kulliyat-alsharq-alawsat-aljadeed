@extends('admin.layout.app')
@section('heading','ربط صفحات الموقع بالمحتوى')
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body"><p>اختر المادة التي تعرضها الصفحة. تعديل النص أو الصورة أو الأجور في المادة ينعكس على الصفحة مباشرة، بالعربية والإنكليزية. عند اختيار «التحرير التقليدي» يرجع المحتوى إلى إدارة الصفحات السابقة.</p>
<form method="post" action="{{ route('admin_content_bindings_save') }}">@csrf
@foreach(['about'=>'صفحة عن الكلية','admissions'=>'صفحة القبول والتسجيل','organization'=>'الهيكل التنظيمي في الروابط المهمة والفوتر'] as $key=>$label)
<div class="meuc-binding-row"><label for="binding-{{ $key }}">{{ $label }}</label><select class="form-control" id="binding-{{ $key }}" name="bindings[{{ $key }}]"><option value="">{{ $key==='organization'?'إخفاء رابط الهيكل من الموقع':'التحرير التقليدي من إدارة الصفحات' }}</option>@foreach($resources as $resource)<option value="{{ $resource->slug }}" @selected(old('bindings.'.$key,$bindings[$key])===$resource->slug)>{{ $resource->title_ar }} — {{ ['published'=>'منشور','draft'=>'مسودة','archived'=>'مؤرشف'][$resource->status] }}</option>@endforeach</select>
@php $current=$resources->firstWhere('slug',$bindings[$key]); @endphp
@if($current)<a class="btn btn-outline-primary mt-2" href="{{ route('admin_ministry_resource_edit',$current) }}">تعديل المادة المرتبطة</a>@endif
<small class="d-block text-muted">المسودة والمادة المؤرشفة لا تظهر للزائر حتى يعاد نشرها.</small></div>
@endforeach
<h2 class="h5 mt-4">عناوين الصفحات وظهورها في القوائم</h2>
@foreach(['about'=>'عن الكلية','faq'=>'القبول والتسجيل'] as $key=>$label)<fieldset class="meuc-copy-card"><legend class="h6">{{ $label }}</legend><div class="row">
@foreach(['ar'=>'العربية','en'=>'الإنكليزية'] as $lang=>$language)<div class="col-12 col-md-6 mb-3"><label for="page-title-{{ $key }}-{{ $lang }}">العنوان — {{ $language }}</label><input class="form-control" id="page-title-{{ $key }}-{{ $lang }}" name="pages[{{ $lang }}][{{ $key }}_title]" required maxlength="200" value="{{ old('pages.'.$lang.'.'.$key.'_title',$pages[$lang]?->{$key.'_title'}) }}"><label class="mt-2" for="page-state-{{ $key }}-{{ $lang }}">الظهور في القوائم</label><select class="form-control" id="page-state-{{ $key }}-{{ $lang }}" name="pages[{{ $lang }}][{{ $key }}_status]"><option value="Show" @selected(old('pages.'.$lang.'.'.$key.'_status',$pages[$lang]?->{$key.'_status'})==='Show')>ظاهر</option><option value="Hide" @selected(old('pages.'.$lang.'.'.$key.'_status',$pages[$lang]?->{$key.'_status'})==='Hide')>مخفي من القوائم</option></select></div>@endforeach
</div></fieldset>@endforeach
<button class="btn btn-primary mt-3">حفظ ربط الصفحات وعناوينها</button>
</form></div></div>
@endsection
