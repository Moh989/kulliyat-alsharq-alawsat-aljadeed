@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; $photoTitle = $photo->localized('caption') ?: $album->localized('name'); @endphp
@section('page_title',$photoTitle.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$photoTitle,'trail'=>[PHOTO_GALLERY=>route('album_gallery'), $album->localized('name')=>route('album_detail',$album->slug)],'eyebrow'=>$isEnglish ? 'PHOTO ALBUM' : 'ألبوم صور'])
<section class="meuc-section"><div class="meuc-container meuc-photo-viewer">
    <img src="{{ asset('uploads/'.$photo->photo) }}" alt="{{ $photo->localized('caption') }}">
    <div class="meuc-photo-nav">
        @if($previous)<a class="meuc-button meuc-button-light" href="{{ route('photo_detail',$previous->id) }}">{{ $isEnglish ? 'Previous photo' : 'الصورة السابقة' }}</a>@else<span></span>@endif
        <a class="meuc-text-link" href="{{ route('album_detail',$album->slug) }}">{{ $isEnglish ? 'Back to the album' : 'العودة إلى الألبوم' }}</a>
        @if($next)<a class="meuc-button" href="{{ route('photo_detail',$next->id) }}">{{ $isEnglish ? 'Next photo' : 'الصورة التالية' }}</a>@else<span></span>@endif
    </div>
</div></section>
@endsection
