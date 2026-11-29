@if(trim(strip_tags((string) $overview)) !== '')
    @php($whySlides = \App\Support\WhyCollegeSlider::visible($isEnglish))
    @php($whySettings = \App\Support\WhyCollegeSlider::load()['settings'])
    <section id="why-our-college" class="meuc-section meuc-paper meuc-why-section {{ count($whySlides) ? '' : 'is-text-only' }}" data-home-section="why" aria-labelledby="why-college-title"><div class="meuc-container meuc-about-grid">
        @if(count($whySlides))
        <div class="meuc-why-gallery" data-why-slider data-autoplay="{{ $whySettings['autoplay'] ? 'true' : 'false' }}" data-interval="{{ $whySettings['interval'] }}" data-transition="{{ $whySettings['transition_ms'] }}" role="region" aria-roledescription="{{ $isEnglish ? 'carousel' : 'عرض شرائح' }}" aria-label="{{ $isEnglish ? 'Life at Middle East University College' : 'صور الحياة في كلية الشرق الأوسط الجامعة' }}">
            <div class="meuc-why-frame">
                <div class="meuc-why-stage" style="--why-transition:{{ $whySettings['transition_ms'] }}ms">
                    @foreach($whySlides as $slide)
                    <figure class="meuc-why-slide {{ $loop->first ? 'is-current' : '' }}" data-why-slide aria-hidden="{{ $loop->first ? 'false' : 'true' }}" role="group" aria-roledescription="{{ $isEnglish ? 'slide' : 'شريحة' }}" aria-label="{{ $loop->iteration }} / {{ $loop->count }}" style="--why-focal-x:{{ $slide['focal_x'] }}%;--why-focal-y:{{ $slide['focal_y'] }}%">
                        <img src="{{ asset($slide['image']) }}" alt="{{ $slide['alt'] }}" width="1280" height="960" loading="lazy" decoding="async" draggable="false">
                        @if($slide['caption'])<figcaption>{{ $slide['caption'] }}</figcaption>@endif
                    </figure>
                    @endforeach
                    <span class="meuc-why-photo-label"><span aria-hidden="true"></span>{{ $isEnglish ? 'MIDDLE EAST UNIVERSITY COLLEGE' : 'كلية الشرق الأوسط الجامعة' }}</span>
                </div>
                <div class="meuc-why-gallery-footer">
                    <span class="meuc-why-gallery-title">{{ $isEnglish ? 'A closer look at college life' : 'تفاصيل تصنع الحياة الجامعية' }}</span>
                    <div class="meuc-why-controls" data-why-controls hidden>
                        <span class="meuc-why-count" dir="ltr"><span data-why-current>01</span><span aria-hidden="true"> / </span><span>{{ str_pad((string)count($whySlides),2,'0',STR_PAD_LEFT) }}</span></span>
                        <button type="button" data-why-prev aria-label="{{ $isEnglish ? 'Previous photo' : 'الصورة السابقة' }}"><i class="fas {{ $isEnglish ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i></button>
                        <button type="button" data-why-next aria-label="{{ $isEnglish ? 'Next photo' : 'الصورة التالية' }}"><i class="fas {{ $isEnglish ? 'fa-arrow-right' : 'fa-arrow-left' }}" aria-hidden="true"></i></button>
                        @if($whySettings['autoplay'])<button type="button" data-why-pause aria-pressed="false" aria-label="{{ $isEnglish ? 'Pause slideshow' : 'إيقاف التبديل التلقائي' }}" data-label-pause="{{ $isEnglish ? 'Pause slideshow' : 'إيقاف التبديل التلقائي' }}" data-label-play="{{ $isEnglish ? 'Play slideshow' : 'تشغيل التبديل التلقائي' }}"><i class="fas fa-pause" aria-hidden="true"></i></button>@endif
                    </div>
                </div>
                <div class="meuc-why-indicators" data-why-controls hidden aria-label="{{ $isEnglish ? 'Choose photo' : 'اختيار الصورة' }}">@foreach($whySlides as $slide)<button type="button" data-why-go="{{ $loop->index }}" aria-label="{{ ($isEnglish ? 'Photo ' : 'الصورة ').$loop->iteration }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"><span></span></button>@endforeach</div>
            </div>
            <span class="meuc-why-status visually-hidden" aria-live="off" aria-atomic="true" data-why-status></span>
        </div>
        @endif
        <div class="meuc-about-copy"><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('why',$isEnglish) }}</p><h2 id="why-college-title">{{ \App\Support\SiteContent::homeTitle('why',$isEnglish) }}</h2><div class="meuc-rich-text">{!! $overview !!}</div>@if($homePage && $homePage->faq_status === 'Show')<a class="meuc-text-link" href="{{ route('faq') }}">{{ $homePage->faq_title }}</a>@endif</div>
    </div></section>
    @endif
