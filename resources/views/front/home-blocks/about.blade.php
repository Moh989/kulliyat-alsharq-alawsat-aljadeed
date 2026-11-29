<section id="about-college" class="meuc-section meuc-video-section meuc-home-about{{ $homeDeparts->isNotEmpty() ? ' has-departments' : '' }}" data-home-section="about" aria-labelledby="about-college-title">
        <div class="meuc-container">
            <div class="meuc-section-heading">
                <div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('about',$isEnglish) }}</p><h2 id="about-college-title">{{ \App\Support\SiteContent::homeTitle('about',$isEnglish) }}</h2></div>
                @if($homePage && $homePage->about_status === 'Show')<a class="meuc-text-link" href="{{ route('about') }}">{{ $isEnglish ? 'Discover our story' : 'تعرّف على كليتنا' }}</a>@endif
            </div>
            @if(trim(strip_tags((string) $mission)) !== '')<div class="meuc-rich-text meuc-mission">{!! $mission !!}</div>@endif
            @php $meucFeaturedUrl = \App\Support\HomePageVideo::url(); $meucFeaturedId = \Illuminate\Support\Str::after($meucFeaturedUrl, '?v='); @endphp
            <div id="meuc-featured-video-column" data-meuc-layout="wide-3">
                <div class="meuc-video-stage fitvidsignore" data-meuc-wide-stage><iframe id="meuc-home-youtube-player" class="fitvidsignore" width="1280" height="720" title="{{ $isEnglish ? 'Middle East University College campus video' : 'فيديو كلية الشرق الأوسط الجامعة' }}" src="https://www.youtube.com/embed/{{ $meucFeaturedId }}?enablejsapi=1&amp;playsinline=1&amp;controls=1&amp;origin={{ rawurlencode(request()->getSchemeAndHttpHost()) }}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe></div>
                <a id="meuc-home-youtube-fallback" class="meuc-text-link" href="{{ $meucFeaturedUrl }}" target="_blank" rel="noopener" hidden>{{ $isEnglish ? 'Watch on YouTube' : 'شاهد الفيديو على يوتيوب' }}</a>
            </div>
        </div>
        @include('front.partials.home-departments')
    </section>
