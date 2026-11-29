@extends('admin.layout.app')
@section('heading','سلايدرات الأقسام')
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body"><h2 class="h5">واجهة مستقلة لكل قسم</h2><p class="mb-0">اختر القسم لإضافة صوره ونصوصه وروابطه، وترتيب شرائحه وضبط الحركة والعرض على الموبايل والحاسبة. لكل قسم شريحة تعريفية جاهزة من بياناته وصورة القسم أو الكلية، ويمكنك تعديلها أو إضافة شرائح أخرى. دمج الأخبار يعرض أخبار القسم المحددة للسلايدر فقط.</p></div></div>
@include('admin.partials.department-slider-select')
@foreach($departments->groupBy('depart_category') as $category=>$group)
<h2 class="h4 mt-4 mb-3">{{ $category==='educational'?'الأقسام الأكاديمية':'الأقسام الإدارية والشعب والوحدات' }}</h2>
<div class="meuc-control-grid mb-4">@foreach($group as $item)
@php $config=\App\Support\DepartmentSlider::load($item);$customized=is_file(\App\Support\DepartmentSlider::path($item->id)); @endphp
<article class="meuc-control-card"><i class="fas {{ $category==='educational'?'fa-university':'fa-sitemap' }}" aria-hidden="true"></i><h3 class="h5">{{ $item->depart_title }}</h3><p>{{ count($config['slides']) }} شريحة · {{ $config['settings']['enabled']?'السلايدر مفعّل':'السلايدر مخفي' }}<br>{{ $customized?'إعدادات خاصة محفوظة':'شريحة تعريفية جاهزة للتخصيص' }}</p><div class="meuc-content-shortcuts"><a class="btn btn-primary" href="{{ route('admin_department_slider',['department'=>$item->id]) }}">إدارة السلايدر</a><a class="btn btn-outline-primary" href="{{ route('departs',$item->id) }}" target="_blank" rel="noopener">عرض القسم</a></div></article>
@endforeach</div>
@endforeach
@if($departments->isEmpty())<div class="card"><div class="card-body">أضف قسماً من إدارة الأقسام أولاً.</div></div>@endif
@endsection
