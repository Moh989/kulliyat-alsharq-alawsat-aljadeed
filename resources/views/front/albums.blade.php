@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',PHOTO_GALLERY.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>PHOTO_GALLERY,'eyebrow'=>$isEnglish ? 'MOMENTS FROM CAMPUS' : 'لحظات من الحياة الجامعية'])
<section class="meuc-section"><div class="meuc-container">
    @if(count($albums) == 0)
        <div class="meuc-empty"><i class="far fa-images" aria-hidden="true"></i><p>{{ $isEnglish ? 'No albums are available yet.' : 'لا توجد ألبومات حالياً.' }}</p><a class="meuc-text-link" href="{{ route('home') }}">{{ HOME }}</a></div>
    @else
        <div class="meuc-gallery-grid">
            @foreach($albums as $item)
            <a class="meuc-album-card" href="{{ route('album_detail', $item->slug) }}">
                <div class="meuc-album-cover"><img loading="lazy" src="{{ asset('uploads/albums/'.$item->photo) }}" alt="" width="640" height="480"><span class="meuc-chip"><i class="fas fa-images" aria-hidden="true"></i> {{ $item->photos->count() }} {{ $isEnglish ? 'Photos' : 'صورة' }}</span></div>
                <div class="meuc-album-copy"><h3>{{ $item->localized('name') }}</h3></div>
            </a>
            @endforeach
        </div>
        <div class="meuc-pagination">{{ $albums->links() }}</div>
    @endif
</div></section>
@endsection
