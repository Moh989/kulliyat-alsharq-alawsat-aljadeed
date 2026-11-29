@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; $tagPosts = collect($all_posts)->filter(fn($item) => in_array($item->id, $all_post_ids)); @endphp
@section('page_title',ALL_POSTS_OF_TAG.' '.$tag_name.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>ALL_POSTS_OF_TAG.' '.$tag_name,'eyebrow'=>TAG])
<section class="meuc-section"><div class="meuc-container">
    @if($tagPosts->isNotEmpty())
        <div class="meuc-news-grid">@foreach($tagPosts as $post)@include('front.partials.news-card',['post'=>$post])@endforeach</div>
    @else
        <div class="meuc-empty"><i class="fas fa-tags" aria-hidden="true"></i><p>{{ NO_POST_FOUND }}</p><a class="meuc-text-link" href="{{ route('home') }}">{{ HOME }}</a></div>
    @endif
</div></section>
@endsection
