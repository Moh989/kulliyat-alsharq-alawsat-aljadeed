@if($setting_data->video_status === 'Show' && $video_data->isNotEmpty())
    <section id="video-library" class="meuc-section meuc-paper" data-home-section="videos" aria-labelledby="video-library-title"><div class="meuc-container">
        <div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('videos',$isEnglish) }}</p><h2 id="video-library-title">{{ \App\Support\SiteContent::homeTitle('videos',$isEnglish) }}</h2></div><a class="meuc-text-link" href="{{ route('video_gallery') }}">{{ $isEnglish ? 'View the full library' : 'عرض المكتبة كاملة' }}</a></div>
        <div class="meuc-home-video-grid">
            @foreach($video_data as $video)<a class="meuc-video-card video-button" href="https://www.youtube.com/watch?v={{ $video->video_id }}" data-home-video="{{ $video->id }}"><div><img loading="lazy" src="https://img.youtube.com/vi/{{ $video->video_id }}/hqdefault.jpg" alt="" width="640" height="360"><span aria-hidden="true"><i class="fas fa-play"></i></span></div><h3>{{ $video->localized('caption') }}</h3></a>@endforeach
        </div>
    </div></section>
    @endif
