@if($items->isNotEmpty())
<section id="{{ $feed === 'news' ? 'latest-news' : 'announcements' }}" class="meuc-section meuc-news-section{{ $feed === 'announcements' ? ' meuc-paper' : '' }}" data-home-section="{{ $feed }}" aria-labelledby="{{ $feed }}-title">
    <div class="meuc-container">
        <div class="meuc-section-heading">
            <div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow($feed,$isEnglish) }}</p><h2 id="{{ $feed }}-title">{{ \App\Support\SiteContent::homeTitle($feed,$isEnglish) }}</h2></div>
            <nav class="meuc-feed-categories" aria-label="{{ $isEnglish ? 'Browse categories' : 'تصفّح التصنيفات' }}">
                @foreach($feedCategories as $category)<a class="meuc-chip" href="{{ route('category', $category->id) }}">{{ $isEnglish ? ($category->sub_category_name_en ?: $category->sub_category_name) : $category->sub_category_name }}</a>@endforeach
            </nav>
        </div>
        <div class="meuc-news-grid{{ $feed === 'news' && $items->count() === 3 ? ' is-featured' : '' }}">
            @foreach($items as $post)@include('front.partials.news-card', ['post' => $post])@endforeach
        </div>
    </div>
</section>
@endif
