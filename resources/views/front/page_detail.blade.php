@extends('front.layout.app')
@php
    $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en';
    $pageTitle=$isEnglish ? ($page_detail->page_title_en ?: $page_detail->page_title) : $page_detail->page_title;
    $pageBody=$isEnglish ? ($page_detail->page_detail_en ?: $page_detail->page_detail) : $page_detail->page_detail;
    $pagePhoto=$isEnglish?($page_detail->page_photo_en?:$page_detail->page_photo):$page_detail->page_photo;
    $department=$page_detail->rDepart;
    $departmentTitle=$department ? ($isEnglish ? ($department->depart_title_en ?: $department->depart_title) : $department->depart_title) : null;
@endphp
@section('page_title',$pageTitle.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$pageTitle,'trail'=>$department ? [$departmentTitle => route('departs',$department->id)] : []])
<section class="meuc-section {{ $page_detail->legacy_page_id ? 'meuc-imported-page' : '' }}"><div class="meuc-container meuc-reading-layout"><article>
    @if($pagePhoto)<div class="meuc-article-photo"><img src="{{ asset('uploads/'.$pagePhoto) }}" alt="{{ $pageTitle }}"></div>@endif
    <div class="meuc-article-meta"><time datetime="{{ $page_detail->updated_at->format('Y-m-d') }}"><i class="far fa-calendar-alt" aria-hidden="true"></i>{{ $page_detail->updated_at->format('d / m / Y') }}</time><span><i class="far fa-eye" aria-hidden="true"></i> {{ $page_detail->visitors }}</span></div>
    <div class="meuc-rich-text meuc-article-body">{!! $pageBody !!}</div>
    @if($page_detail->is_share == 1)@include('front.partials.share-links',['shareUrl'=>route('page_detail',$page_detail->id),'shareTitle'=>$pageTitle])@endif
</article></div></section>
@endsection
