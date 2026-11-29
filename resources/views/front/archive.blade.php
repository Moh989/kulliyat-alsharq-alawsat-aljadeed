@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',ALL_POSTS_OF.' '.$updated_date.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>ALL_POSTS_OF.' '.$updated_date,'eyebrow'=>ARCHIVE])
<section class="meuc-section"><div class="meuc-container">
    @if(count($post_data_archive))
        <div class="meuc-news-grid">@foreach($post_data_archive as $post)@include('front.partials.news-card',['post'=>$post])@endforeach</div>
        <div class="meuc-pagination">{{ $post_data_archive->links() }}</div>
    @else
        <div class="meuc-empty"><i class="far fa-calendar-alt" aria-hidden="true"></i><p>{{ NO_POST_FOUND }}</p><a class="meuc-text-link" href="{{ route('home') }}">{{ HOME }}</a></div>
    @endif
</div></section>
@endsection
