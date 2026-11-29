@php
    $newsEnglish = ($current_short_name ?? session('session_short_name', $global_short_name)) === 'en';
    $newsTitle = $newsEnglish ? ($post->post_title_en ?: $post->post_title) : $post->post_title;
    $newsCategory = $newsEnglish ? ($post->rSubCategory->sub_category_name_en ?? ($post->rSubCategory->sub_category_name ?? '')) : ($post->rSubCategory->sub_category_name ?? '');
@endphp
<article class="meuc-news-card">
    <a href="{{ route('news_detail',$post->id) }}">
        <div class="meuc-news-image">@if($newsCategory)<span class="meuc-news-badge">{{ $newsCategory }}</span>@endif<img loading="lazy" src="{{ is_file(public_path('uploads/'.$post->post_photo)) ? asset('uploads/'.$post->post_photo) : asset('uploads/default.png') }}" alt="" width="640" height="400"></div>
        <div class="meuc-news-copy"><div class="meuc-news-meta"><span>{{ $newsCategory }}</span><time datetime="{{ $post->created_at->format('Y-m-d') }}"><i class="far fa-calendar-alt" aria-hidden="true"></i>{{ $post->created_at->format('d / m / Y') }}</time></div>
        <h3>{{ $newsTitle }}</h3><span class="meuc-read-more">{{ $newsEnglish ? 'Read the story' : 'اقرأ التفاصيل' }}</span></div>
    </a>
</article>
