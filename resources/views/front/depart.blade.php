@extends('front.layout.app')
@php
    $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en';
    $departTitle=$isEnglish ? ($depart_data->depart_title_en ?: $depart_data->depart_title) : $depart_data->depart_title;
    $mission=$isEnglish ? $depart_data->page_mission_en : $depart_data->page_mission;
    $isAcademic=$depart_data->depart_category === 'educational';
    $departmentResources=\App\Models\InstitutionalResource::published()->where('department_id',$depart_data->id)->whereIn('kind',['programme','course_guide'])->get();
@endphp
@section('page_title', $departTitle.' | '.$global_web_name)
@section('main_content')
@if($departmentSlides)
@include('front.partials.hero-slider',['slider'=>$departmentSlider,'slides'=>$departmentSlides,'heroLabel'=>$departTitle,'heroDepartmentId'=>$depart_data->id])
@else
@include('front.partials.page-heading',['title'=>$departTitle,'eyebrow'=>$isAcademic ? ($isEnglish ? 'ACADEMIC DEPARTMENT' : 'القسم العلمي') : ($isEnglish ? 'COLLEGE ADMINISTRATION' : 'تشكيلات الكلية')])
@endif
<section class="meuc-section" id="department-overview"><div class="meuc-container meuc-depart-overview">
    <article><p class="meuc-eyebrow">{{ $isEnglish ? 'LEARN. EXPLORE. GROW.' : 'مسارك نحو المعرفة' }}</p><h2>{{ ABOUT_UNIV }} {{ $departTitle }}</h2><div class="meuc-rich-text">{!! $mission !!}</div>
        @if($isAcademic)<a class="meuc-button" href="{{ route('institution_section','faculty') }}?department={{ $depart_data->id }}">{{ $isEnglish ? 'Meet our faculty' : 'دليل التدريسيين' }}</a>@endif</article>
    <a href="{{ \App\Support\HomePageVideo::url() }}" class="meuc-campus-photo meuc-depart-video video-button"><img src="{{ asset(\App\Support\CampusPhoto::path()) }}" width="1100" height="1271" loading="lazy" alt="{{ $isEnglish ? 'Discover campus life' : 'تعرّف على الحياة الجامعية' }}"><span><i class="fas fa-play" aria-hidden="true"></i>{{ $isEnglish ? 'Watch the campus film' : 'شاهد الكلية عن قرب' }}</span></a>
</div></section>
@if($depart_data->childrenRecursive->isNotEmpty())
<section class="meuc-section meuc-paper"><div class="meuc-container"><div class="meuc-section-heading"><h2>{{ $isEnglish ? 'Divisions and units' : 'الشعب والوحدات' }}</h2></div><div class="meuc-resource-grid">@foreach($depart_data->childrenRecursive as $child)<a class="meuc-resource" href="{{ route('departs',$child->id) }}"><i class="fas fa-sitemap" aria-hidden="true"></i><span>{{ $isEnglish ? ($child->depart_title_en ?: $child->depart_title) : $child->depart_title }}</span></a>@endforeach</div></div></section>
@endif
@if(!$isAcademic && ($links_data->isNotEmpty() || $upload_center_data->isNotEmpty() || $departmentResources->isNotEmpty()))
@include('front.partials.department-guide')
@elseif($links_data->isNotEmpty() || $upload_center_data->isNotEmpty() || $departmentResources->isNotEmpty())
<section class="meuc-section meuc-paper"><div class="meuc-container"><div class="meuc-section-heading"><h2>{{ $isEnglish ? 'Programmes and student resources' : 'البرامج وموارد الطلبة' }}</h2></div>
@if($departmentResources->isNotEmpty())<div class="meuc-resource-grid">@foreach($departmentResources as $resource)<a class="meuc-resource" href="{{ route('institution_resource',$resource->slug) }}"><i class="fas fa-book-open" aria-hidden="true"></i><span>{{ $isEnglish ? $resource->title_en : $resource->title_ar }}</span></a>@endforeach</div>@endif
@include('front.partials.resource-links')
</div></section>
@endif
@if($post_data->isNotEmpty())
<section class="meuc-section"><div class="meuc-container"><div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ $isEnglish ? 'FROM THE DEPARTMENT' : 'من داخل القسم' }}</p><h2>{{ POSTS }}</h2></div></div><div class="meuc-news-grid">@foreach($post_data as $post)@include('front.partials.news-card',['post'=>$post])@endforeach</div></div></section>
@endif
@endsection
