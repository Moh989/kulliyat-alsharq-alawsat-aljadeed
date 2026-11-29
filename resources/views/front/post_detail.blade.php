@extends('front.layout.app')
@php
    $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en';
    $title=$isEnglish ? ($post_detail->post_title_en ?: $post_detail->post_title) : $post_detail->post_title;
    $body=$isEnglish ? ($post_detail->post_detail_en ?: $post_detail->post_detail) : $post_detail->post_detail;
    $description=\Illuminate\Support\Str::limit(strip_tags($body),150);
    $image=asset('uploads/'.$post_detail->post_photo);
    $categoryTitle=$isEnglish ? ($post_detail->rSubCategory->sub_category_name_en ?? '') : ($post_detail->rSubCategory->sub_category_name ?? '');
@endphp
@section('page_title',$title)
@section('meta_description',$description)
@section('og_title',$title)
@section('og_description',$description)
@section('og_image',$image)
@section('twitter_title',$title)
@section('twitter_description',$description)
@section('twitter_image',$image)
@section('main_content')
@include('front.partials.page-heading',['title'=>$title,'trail'=>$post_detail->rSubCategory ? [$categoryTitle=>route('category',$post_detail->sub_category_id)] : [],'eyebrow'=>$isEnglish ? 'COLLEGE NEWS' : 'أخبار الكلية'])
<section class="meuc-section"><div class="meuc-container meuc-article-layout"><article>
    <div class="meuc-article-photo"><img src="{{ $image }}" alt="{{ $title }}"></div>
    <div class="meuc-article-meta">@if($post_detail->rSubCategory)<a href="{{ route('category',$post_detail->sub_category_id) }}">{{ $categoryTitle }}</a>@endif<time datetime="{{ $post_detail->created_at->format('Y-m-d') }}"><i class="far fa-calendar-alt" aria-hidden="true"></i>{{ $post_detail->created_at->format('d / m / Y') }}</time><span><i class="far fa-eye" aria-hidden="true"></i> {{ $post_detail->visitors }}</span></div>
    <div class="meuc-rich-text meuc-article-body">{!! $body !!}</div>
    @if($post_detail->attachment)<p><a class="meuc-button" href="{{ route('news_attachment',$post_detail->id) }}">{{ $isEnglish?'Download attachment':'تنزيل المرفق' }} — {{ $post_detail->attachment_name ?: ($isEnglish?'Document':'المستند') }}</a></p>@endif
    
    @if($tag_data->isNotEmpty())<div class="meuc-tags"><h2>{{ TAGS }}</h2>@foreach($tag_data as $tag)<a href="{{ route('tag_posts_show',$tag->tag_name) }}">{{ $tag->tag_name }}</a>@endforeach</div>@endif
    @if($post_detail->is_share == 1)@include('front.partials.share-links',['shareUrl'=>route('news_detail',$post_detail->id),'shareTitle'=>$title])@endif
    @if($post_detail->is_comment == 1)<section class="comment-fb"><h2>{{ COMMENT }}</h2><div id="disqus_thread"></div>{!! $global_setting_data->disqus_code !!}</section>@endif
</article><aside class="meuc-news-aside"><p class="meuc-eyebrow">{{ $isEnglish ? 'KEEP EXPLORING' : 'ابقَ على اطلاع' }}</p><h2>{{ RELATED_NEWS }}</h2>@foreach($related_post_array->where('id','!=',$post_detail->id)->take(4) as $related)<a href="{{ route('news_detail',$related->id) }}"><img loading="lazy" src="{{ asset('uploads/'.$related->post_photo) }}" alt=""><span>{{ $isEnglish ? ($related->post_title_en ?: $related->post_title) : $related->post_title }}<small>{{ $related->created_at->format('d / m / Y') }}</small></span></a>@endforeach</aside></div></section>
@endsection
