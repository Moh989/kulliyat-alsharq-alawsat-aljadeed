@extends('front.layout.app')
@php
    $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en';
    $categoryTitle=$isEnglish ? ($sub_category_data->sub_category_name_en ?: $sub_category_data->sub_category_name) : $sub_category_data->sub_category_name;
@endphp
@section('page_title',$categoryTitle.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$categoryTitle,'eyebrow'=>$isEnglish ? 'NEWS AND UPDATES' : 'الأخبار والمستجدات'])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-category-bar"><span><i class="far fa-newspaper" aria-hidden="true"></i>{{ $isEnglish ? 'From the college, to you' : 'آخر المستجدات من كليتك' }}</span><form action="{{ route('search_result') }}" method="post">@csrf<input type="hidden" name="sub_category" value="{{ $sub_category_data->id }}"><label class="sr-only" for="category-search">{{ $isEnglish ? 'Search news' : 'ابحث في الأخبار' }}</label><input id="category-search" type="search" name="text_item" placeholder="{{ $isEnglish ? 'Search this category…' : 'ابحث في هذا التصنيف…' }}" required><button type="submit" aria-label="{{ $isEnglish ? 'Search' : 'بحث' }}"><i class="fas fa-search" aria-hidden="true"></i></button></form></div>
    @if($post_data->count())<div class="meuc-news-grid">@foreach($post_data as $post)@include('front.partials.news-card',['post'=>$post])@endforeach</div>
    <div class="meuc-pagination">{{ $post_data->links() }}</div>
    @else<div class="meuc-empty"><i class="far fa-newspaper" aria-hidden="true"></i><h2>{{ NO_POST_FOUND }}</h2><a class="meuc-text-link" href="{{ route('home') }}">{{ HOME }}</a></div>@endif
</div></section>
@endsection
