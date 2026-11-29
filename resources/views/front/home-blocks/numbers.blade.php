@php
        $rankings = [];
        foreach (['global', 'arabian', 'local'] as $rank) {
            $value = $setting_data->{'ranking_'.$rank.($isEnglish ? '_en' : '')};
            if (trim(strip_tags((string) $value)) !== '') $rankings[$rank] = $value;
        }
    @endphp
    @if(count($rankings))
    <section id="college-numbers" class="meuc-section meuc-paper" data-home-section="numbers" aria-labelledby="college-numbers-title"><div class="meuc-container">
        <div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('numbers',$isEnglish) }}</p><h2 id="college-numbers-title">{{ \App\Support\SiteContent::homeTitle('numbers',$isEnglish) }}</h2></div></div>
        <div class="meuc-ranking-grid">
            @foreach($rankings as $key => $value)<article class="meuc-ranking-card"><span class="meuc-ranking-icon" aria-hidden="true"><i class="fas {{ ['global' => 'fa-globe', 'arabian' => 'fa-landmark', 'local' => 'fa-map-marker-alt'][$key] }}"></i></span><h3>{{ $meucRankingTitles[$key] ?? ['global' => INTERNATIONAL_RANK, 'arabian' => ARAB_RANK, 'local' => LOCAL_RANK][$key] }}</h3><div class="meuc-rich-text">{!! $value !!}</div></article>@endforeach
        </div>
    </div></section>
    @endif
