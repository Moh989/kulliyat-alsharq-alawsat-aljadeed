@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',PHOTO_GALLERY.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>PHOTO_GALLERY,'eyebrow'=>$isEnglish ? 'MOMENTS FROM CAMPUS' : 'لحظات من الحياة الجامعية'])
<section class="meuc-section"><div class="meuc-container">
    @if(count($photos) == 0)
        <div class="meuc-empty"><i class="far fa-image" aria-hidden="true"></i><p>{{ $isEnglish ? 'No photos are available yet.' : 'لا توجد صور حالياً.' }}</p></div>
    @else
        <div class="meuc-gallery-grid">
            @foreach($photos as $item)
            <figure class="meuc-photo-figure">
                <a class="meuc-photo-tile" href="{{ asset('uploads/'.$item->photo) }}" data-fancybox="gallery" data-caption="{{ $item->localized('caption') }}" aria-label="{{ $item->localized('caption') ?: ($isEnglish ? 'Open photo' : 'عرض الصورة') }}"><img src="{{ asset('uploads/'.$item->photo) }}" alt="{{ $item->localized('caption') }}" loading="lazy" width="640" height="480"></a>
                <figcaption>{{ $item->localized('caption') }}<time datetime="{{ \Carbon\Carbon::parse($item->created_at)->format('Y-m-d') }}">{{ \Carbon\Carbon::parse($item->created_at)->format('d / m / Y') }}</time></figcaption>
            </figure>
            @endforeach
        </div>
        <div class="meuc-pagination">{{ $photos->links() }}</div>
    @endif
</div></section>
@endsection
