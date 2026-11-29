@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',$album->localized('name').' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$album->localized('name'),'trail'=>[PHOTO_GALLERY=>route('album_gallery')],'eyebrow'=>$isEnglish ? 'PHOTO ALBUM' : 'ألبوم صور'])
<section class="meuc-section"><div class="meuc-container">
    
    @if($album->localized('description'))<p class="meuc-album-intro">{{ $album->localized('description') }}</p>@endif
    @if(count($photos) == 0)
        <div class="meuc-empty"><i class="far fa-image" aria-hidden="true"></i><p>{{ $isEnglish ? 'No photos have been added to this album yet.' : 'لم تُضف صور إلى هذا الألبوم بعد.' }}</p><a class="meuc-text-link" href="{{ route('album_gallery') }}">{{ PHOTO_GALLERY }}</a></div>
    @else
        <div class="meuc-gallery-grid">
            @foreach($photos as $item)
            <figure class="meuc-photo-figure">
                <a class="meuc-photo-tile" href="{{ asset('uploads/'.$item->photo) }}" data-fancybox="gallery" data-caption="{{ $item->localized('caption') }}" aria-label="{{ $item->localized('caption') ?: ($isEnglish ? 'Open photo' : 'عرض الصورة') }}"><img src="{{ asset('uploads/'.$item->photo) }}" alt="{{ $item->localized('caption') }}" loading="lazy" width="640" height="480"></a>
                @if($item->localized('caption'))<figcaption>{{ $item->localized('caption') }}</figcaption>@endif
            </figure>
            @endforeach
        </div>
        <div class="meuc-pagination">{{ $photos->links() }}</div>
    @endif
</div></section>
@endsection
