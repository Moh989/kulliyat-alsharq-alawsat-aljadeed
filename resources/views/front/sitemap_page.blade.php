@extends('front.layout.app')
@php
    $current_short_name = session('session_short_name', $global_short_name);
    $isEnglish = $current_short_name === 'en';
    $isAr = !$isEnglish;
@endphp
@section('page_title',SITEMAP.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>SITEMAP,'eyebrow'=>$isEnglish ? 'EVERYTHING IN ONE PLACE' : 'كل صفحات الموقع في مكان واحد'])
<section class="meuc-section"><div class="meuc-container">
        <div class="meuc-sitemap-search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <label class="sr-only" for="sitemapSearch">{{ $isAr ? 'للبحث ضمن خارطة الموقع' : 'Search within sitemap' }}</label>
            <input type="search" id="sitemapSearch" placeholder="{{ $isAr ? 'ابحث ضمن خارطة الموقع…' : 'Search within the sitemap…' }}" autocomplete="off">
        </div>

        <ul class="sitemap-tree meuc-sitemap-tree" id="sitemapTree">

            {{-- الرئيسية --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-home" aria-hidden="true"></i>{{ HOME }}</span>
                <ul class="sm-children">
                    <li><a href="{{ route('about') }}" class="sm-child-link clr-blue">{{ $page_data->about_title ?? ABOUT }}</a></li>
                    <li><a href="{{ route('contact') }}" class="sm-child-link clr-blue">{{ $page_data->contact_title ?? CONTACT }}</a></li>
                    <li><a href="{{ route('faq') }}" class="sm-child-link clr-blue">{{ $page_data->faq_title ?? FAQ_LABEL }}</a></li>
                    @if($page_data->terms_status === 'Show')<li><a href="{{ route('terms') }}" class="sm-child-link clr-blue">{{ $page_data->terms_title ?? TERMS_LABEL }}</a></li>@endif
                    <li><a href="{{ route('privacy') }}" class="sm-child-link clr-blue">{{ $page_data->privacy_title ?? PRIVACY_LABEL }}</a></li>
                </ul>
            </li>

            @if($institutional_resources->isNotEmpty())<li class="sm-node"><span class="sm-node-text"><i class="fas fa-book-open" aria-hidden="true"></i>{{ $isEnglish?'College resources and services':'موارد الكلية وخدماتها' }}</span><ul class="sm-children"><li><a class="sm-child-link clr-blue" href="{{ route('institution_directory') }}">{{ $isEnglish?'College directory':'دليل الكلية' }}</a></li>@foreach($institutional_resources as $resource)<li><a class="sm-child-link clr-blue" href="{{ route('institution_resource',$resource->slug) }}">{{ $isEnglish?$resource->title_en:$resource->title_ar }}</a></li>@endforeach</ul></li>@endif
            {{-- الأقسام --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-university" aria-hidden="true"></i>{{ EDU_DPT }}</span>
                <ul class="sm-children">
                    @foreach($departs as $dept)
                        @include('front.partials.sitemap_dept_item', ['dept' => $dept, 'isAr' => $isAr])
                    @endforeach
                </ul>
            </li>

            {{-- التصنيفات --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-layer-group" aria-hidden="true"></i>{{ CATEGORIES }}</span>
                <ul class="sm-children">
                    @foreach($categories as $cat)
                        <li><a href="{{ route('category', $cat->id) }}" class="sm-child-link clr-green">{{ $isAr ? $cat->sub_category_name : ($cat->sub_category_name_en ?: $cat->sub_category_name) }}</a></li>
                    @endforeach
                </ul>
            </li>

            {{-- الملتيميديا --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-photo-video" aria-hidden="true"></i>{{ GALLERY }}</span>
                <ul class="sm-children">
                    <li><a href="{{ route('album_gallery') }}" class="sm-child-link clr-teal">{{ PHOTO_GALLERY }}</a></li>
                    <li><a href="{{ route('video_gallery') }}" class="sm-child-link clr-teal">{{ VIDEO_GALLERY }}</a></li>
                    @foreach($albums as $album)
                        <li><a href="{{ route('album_detail', $album->slug) }}" class="sm-child-link clr-blue">{{ $album->localized('name') }}</a></li>
                    @endforeach
                </ul>
            </li>

            {{-- المنشورات --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-newspaper" aria-hidden="true"></i>{{ POSTS }}</span>
                <ul class="sm-children">
                    @foreach($posts as $post)
                        <li><a href="{{ route('news_detail', $post->id) }}" class="sm-child-link clr-red">{{ $isAr ? $post->post_title : ($post->post_title_en ?: $post->post_title) }}</a></li>
                    @endforeach
                </ul>
            </li>

            {{-- Tags --}}
            <li class="sm-node">
                <span class="sm-node-text"><i class="fas fa-tags" aria-hidden="true"></i>{{ TAGS }}</span>
                <ul class="sm-children">
                    @foreach($tags as $tag)
                        <li><a href="{{ route('tag_posts_show', $tag->tag_name) }}" class="sm-child-link clr-gold">{{ $tag->tag_name }}</a></li>
                    @endforeach
                </ul>
            </li>

        </ul>
</div></section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('sitemapSearch');
    var tree = document.getElementById('sitemapTree');

    searchInput.addEventListener('input', function() {
        var query = this.value.trim().toLowerCase();
        var allNodes = tree.querySelectorAll('.sm-node');

        if (!query) {
            // Show everything
            tree.querySelectorAll('.sm-hidden').forEach(function(el) {
                el.classList.remove('sm-hidden');
            });
            return;
        }

        allNodes.forEach(function(node) {
            var children = node.querySelectorAll('.sm-child-link, .sm-dept-link');
            var nodeTitle = node.querySelector('.sm-node-text');
            var titleMatch = nodeTitle && nodeTitle.textContent.toLowerCase().indexOf(query) !== -1;
            var anyChildMatch = false;

            children.forEach(function(child) {
                var li = child.closest('li');
                if (child.textContent.toLowerCase().indexOf(query) !== -1) {
                    anyChildMatch = true;
                    if (li) li.classList.remove('sm-hidden');
                    // Show parent li's up the tree
                    var parent = li.parentElement;
                    while (parent && parent !== node) {
                        if (parent.tagName === 'LI') parent.classList.remove('sm-hidden');
                        parent = parent.parentElement;
                    }
                } else {
                    if (li) li.classList.add('sm-hidden');
                }
            });

            if (titleMatch || anyChildMatch) {
                node.classList.remove('sm-hidden');
            } else {
                node.classList.add('sm-hidden');
            }
        });
    });
});
</script>
@endsection
