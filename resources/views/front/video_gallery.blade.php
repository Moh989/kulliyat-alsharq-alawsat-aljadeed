@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',VIDEO_GALLERY.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>VIDEO_GALLERY,'eyebrow'=>$isEnglish ? 'WATCH THE COLLEGE' : 'شاهد الكلية عن قرب'])
<section class="meuc-section"><div class="meuc-container">
    @if(request()->filled('video'))<p><a class="meuc-text-link" href="{{ route('video_gallery') }}">{{ $isEnglish?'All videos':'جميع الفيديوهات' }}</a></p>@endif
    @if(count($videos) == 0)
        <div class="meuc-empty"><i class="fas fa-video" aria-hidden="true"></i><p>{{ $isEnglish ? 'No videos are available yet.' : 'لا توجد فيديوهات حالياً.' }}</p></div>
    @else
        <div class="meuc-gallery-grid is-three">
            @foreach($videos as $item)
            <a id="video-{{ $item->id }}" class="meuc-video-card video-button" href="https://www.youtube.com/watch?v={{ $item->video_id }}"><div><img loading="lazy" src="https://img.youtube.com/vi/{{ $item->video_id }}/hqdefault.jpg" alt=""><span aria-hidden="true"><i class="fas fa-play"></i></span></div><h3>{{ $item->localized('caption') }}</h3></a>
            @endforeach
        </div>
        <div class="meuc-pagination">{{ $videos->links() }}</div>
    @endif
</div></section>
@endsection
