@php $importantLinks=\App\Support\ImportantLinks::visible($isEnglish); @endphp
@if($importantLinks)
<section id="important-links" class="meuc-section" data-home-section="links" aria-labelledby="important-links-title"><div class="meuc-container">
    <div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('links',$isEnglish) }}</p><h2 id="important-links-title">{{ \App\Support\SiteContent::homeTitle('links',$isEnglish) }}</h2></div></div>
    <div class="meuc-home-service-links meuc-resource-grid">
    @foreach($importantLinks as $link)
        <a class="{{ $link['featured']?'meuc-organization-feature':'meuc-resource' }}" data-important-link="{{ $link['id'] }}" href="{{ $link['href'] }}" @if($link['open_new_tab']) target="_blank" rel="noopener noreferrer" @endif>
            @if($link['featured'])<span class="meuc-organization-icon"><i class="fas fa-{{ $link['icon'] }}" aria-hidden="true"></i></span>@else<i class="fas fa-{{ $link['icon'] }}" aria-hidden="true"></i>@endif
            <span class="meuc-link-copy"><strong>{{ $link['title'] }}</strong>@if($link['description'])<small>{{ $link['description'] }}</small>@endif</span>
            @if($link['featured'])<span class="meuc-organization-arrow"><i class="fas {{ $isEnglish?'fa-arrow-right':'fa-arrow-left' }}" aria-hidden="true"></i></span>@endif
            @if($link['open_new_tab'])<span class="sr-only">{{ $isEnglish?' (opens in a new tab)':' (يفتح في تبويب جديد)' }}</span>@endif
        </a>
    @endforeach
    </div>
</div></section>
@endif
