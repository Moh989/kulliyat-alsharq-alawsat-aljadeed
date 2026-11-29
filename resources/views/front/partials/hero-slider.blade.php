@if(count($slides))
@php $heroSettings=$slider['settings']; $heroEnglish=($language ?? $current_short_name)==='en'; @endphp
<section class="meuc-hero meuc-hero-v3{{ isset($heroDepartmentId)?' meuc-department-hero':'' }}" @isset($heroDepartmentId) data-department-slider="{{ $heroDepartmentId }}" @endisset aria-label="{{ $heroLabel ?? ($heroEnglish ? 'Discover Middle East University College' : 'تعرّف على كلية الشرق الأوسط الجامعة') }}" aria-roledescription="{{ $heroEnglish ? 'carousel' : 'عرض شرائح' }}" data-hero-settings="{{ json_encode($heroSettings) }}" data-effect="{{ $heroSettings['effect'] }}" style="--hero-height:{{ (int)$heroSettings['height'] }}px;--hero-mobile-height:{{ (int)$heroSettings['mobile_height'] }}px;--hero-transition:{{ (int)$heroSettings['transition_ms'] }}ms;--hero-interval:{{ (int)$heroSettings['interval'] }}s">
    <div class="mySwiper meuc-slides">
        @foreach($slides as $slide)
        <article class="swiper-slide meuc-slide{{ $loop->first ? ' is-current' : '' }}{{ mb_strlen($slide['title'])>65 ? ' is-long-title' : '' }}" data-slide data-slide-id="{{ $slide['id'] }}" data-position="{{ $slide['position'] }}" data-vertical="{{ $slide['vertical'] }}" data-title-size="{{ $slide['title_size'] }}" role="group" aria-roledescription="{{ $heroEnglish ? 'slide' : 'شريحة' }}" aria-label="{{ $loop->iteration }} / {{ count($slides) }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}" @unless($loop->first) inert @endunless style="--slide-overlay:{{ (int)$slide['overlay']/100 }};--focal-x:{{ (int)$slide['focal_x'] }}%;--focal-y:{{ (int)$slide['focal_y'] }}%;--mobile-focal-x:{{ (int)$slide['mobile_focal_x'] }}%;--mobile-focal-y:{{ (int)$slide['mobile_focal_y'] }}%">
            <div class="meuc-slide-media"><img src="{{ asset($slide['image']) }}" alt="" width="1920" height="1080" decoding="async" @if($loop->first) fetchpriority="high" loading="eager" @else loading="lazy" @endif></div>
            <div class="meuc-slide-shade" aria-hidden="true"></div>
            <div class="meuc-hero-copy">
                <div class="meuc-slide-eyebrow" data-slide-eyebrow @if(!$slide['eyebrow']) hidden @endif><span aria-hidden="true"></span>{{ $slide['eyebrow'] }}</div>
                @if($loop->first)<h1 data-slide-title>{{ $slide['title'] }}</h1>@else<h2 data-slide-title>{{ $slide['title'] }}</h2>@endif
                <p class="meuc-slide-description" data-slide-description @if(!$slide['description']) hidden @endif>{{ $slide['description'] }}</p>
                <div class="meuc-hero-actions">
                    <a class="meuc-button meuc-button-gold" data-slide-primary href="{{ $slide['button_url'] ?: '#' }}" @if(!$slide['button'] || !$slide['button_url']) hidden @endif>{{ $slide['button'] }}</a>
                    <a class="meuc-button meuc-button-outline" data-slide-secondary href="{{ $slide['secondary_url'] ?: '#' }}" @if(!$slide['secondary'] || !$slide['secondary_url']) hidden @endif>{{ $slide['secondary'] }}</a>
                </div>
            </div>
        </article>
        @endforeach
    </div>
    <div class="meuc-hero-ambience" aria-hidden="true"></div>
    <div class="meuc-hero-bottom meuc-container">
        <div class="meuc-hero-signature"><span aria-hidden="true"></span><span>{{ $heroEnglish ? 'MIDDLE EAST UNIVERSITY COLLEGE' : 'كلية الشرق الأوسط الجامعة' }}<small>{{ $heroEnglish ? 'BAGHDAD, IRAQ' : 'بغداد، العراق' }}</small></span></div>
        <div class="meuc-slider-pagination" aria-label="{{ $heroEnglish ? 'Select a slide' : 'اختيار شريحة' }}" @if(!$heroSettings['show_pagination'] || count($slides)<2) hidden @endif>
            @foreach($slides as $slide)<button type="button" data-slide-to="{{ $loop->index }}" aria-label="{{ $heroEnglish ? 'Go to slide ' : 'انتقل إلى الشريحة ' }}{{ $loop->iteration }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"><span></span></button>@endforeach
        </div>
        <div class="meuc-slider-controls" @if(count($slides)<2) hidden @endif>
            <span data-slide-count dir="ltr">01 / {{ str_pad(count($slides),2,'0',STR_PAD_LEFT) }}</span>
            <button class="meuc-slider-step" type="button" data-slide-prev aria-label="{{ $heroEnglish ? 'Previous slide' : 'الشريحة السابقة' }}" @unless($heroSettings['show_controls']) hidden @endunless><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg></button>
            <button class="meuc-slider-step" type="button" data-slide-next aria-label="{{ $heroEnglish ? 'Next slide' : 'الشريحة التالية' }}" @unless($heroSettings['show_controls']) hidden @endunless><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg></button>
            <button type="button" data-slide-pause aria-pressed="false" aria-label="{{ $heroEnglish ? 'Pause slideshow' : 'إيقاف العرض التلقائي' }}"><svg data-pause-icon viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg><svg data-play-icon viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" hidden><path d="m8 5 11 7-11 7Z"/></svg></button>
        </div>
    </div>
    <div class="meuc-hero-progress" aria-hidden="true" @if(count($slides)<2) hidden @endif><span></span></div>
    <p class="sr-only" data-slide-announcement aria-live="polite" aria-atomic="true"></p>
</section>
@endif
