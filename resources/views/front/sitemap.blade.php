@php echo '<'.'?xml version="1.0" encoding="UTF-8"?'.'>'; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

    {{-- الصفحة الرئيسية --}}
    <url>
        <loc>{{ route('home') }}</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

    {{-- صفحة من نحن --}}
    <url>
        <loc>{{ route('about') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>

    {{-- صفحة اتصل بنا --}}
    <url>
        <loc>{{ route('contact') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- الأسئلة الشائعة --}}
    <url>
        <loc>{{ route('faq') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    {{-- الشروط والأحكام --}}
    <url>
        <loc>{{ route('terms') }}</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    {{-- سياسة الخصوصية --}}
    <url>
        <loc>{{ route('privacy') }}</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    {{-- إخلاء المسؤولية --}}
    <url>
        <loc>{{ route('disclaimer') }}</loc>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    {{-- معرض الصور --}}
    <url>
        <loc>{{ route('photo_gallery') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- معرض الفيديو --}}
    <url>
        <loc>{{ route('video_gallery') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- معرض الألبومات --}}
    <url>
        <loc>{{ route('album_gallery') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- صفحة الخريجين --}}
    <url>
        <loc>{{ route('graduates') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    {{-- بولونيا --}}
    <url>
        <loc>{{ route('bologna') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    {{-- الأخبار والمقالات --}}
    @foreach($posts as $post)
    <url>
        <loc>{{ route('news_detail', $post->id) }}</loc>
        <lastmod>{{ $post->updated_at->toW3cString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- الصفحات --}}
    @foreach($pages as $page)
    <url>
        <loc>{{ route('page_detail', $page->id) }}</loc>
        <lastmod>{{ $page->updated_at->toW3cString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach

    {{-- الأقسام --}}
    @foreach($departs as $depart)
    <url>
        <loc>{{ route('departs', $depart->id) }}</loc>
        <lastmod>{{ $depart->updated_at->toW3cString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- التصنيفات الفرعية --}}
    @foreach($categories as $category)
    <url>
        <loc>{{ route('category', $category->id) }}</loc>
        <lastmod>{{ $category->updated_at->toW3cString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach

    {{-- الألبومات --}}
    @foreach($albums as $album)
    <url>
        <loc>{{ route('album_detail', $album->slug) }}</loc>
        <lastmod>{{ $album->updated_at->toW3cString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>
    @endforeach

    {{-- الوسوم --}}
    @foreach($tags as $tag)
    <url>
        <loc>{{ route('tag_posts_show', $tag->tag_name) }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.4</priority>
    </url>
    @endforeach

</urlset>
