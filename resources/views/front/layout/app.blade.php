@php
    $current_short_name = session('session_short_name', $global_short_name);
    $current_lang_id = $global_language_data->firstWhere('short_name', $current_short_name)->id;
    $page_data = \App\Models\Page::where('language_id', $current_lang_id)->first();
    $isEnglish = $current_short_name === 'en';
    $localPreview = app()->environment('local') && config('meuc.local_preview') && config('database.default') === 'sqlite';
    $chatEnabled = request()->routeIs('home') && \App\Support\SiteContent::chatEnabled();
@endphp
<!DOCTYPE html>
<html lang="{{ $current_short_name }}" dir="{{ $isEnglish ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page_title', $global_web_name)</title>
    <meta name="description" content="@yield('meta_description', $global_web_name)">
    <meta property="og:title" content="@yield('og_title', $global_web_name)">
    <meta property="og:description" content="@yield('og_description', $global_web_name)">
    <meta property="og:image" content="@yield('og_image', asset('uploads/'.$global_setting_data->logo))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('twitter_title', $global_web_name)">
    <meta name="twitter:description" content="@yield('twitter_description', $global_web_name)">
    <meta name="twitter:image" content="@yield('twitter_image', asset('uploads/'.$global_setting_data->logo))">
    @include('front.partials.institution-seo')
    @if($localPreview)<meta name="robots" content="noindex, nofollow">@endif
    <link rel="icon" href="{{ asset('uploads/'.$global_setting_data->favicon) }}">
    <link rel="preload" href="{{ asset('meuc-design/fonts/din-next-lt-arabic-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    @include('front.layout.styles')
    <link rel="stylesheet" href="{{ asset('meuc-design/campus.css') }}?v={{ filemtime(public_path('meuc-design/campus.css')) }}">
    <link rel="stylesheet" href="{{ asset('meuc-design/administrative-menu.css') }}?v={{ filemtime(base_path('public/meuc-design/administrative-menu.css')) }}">
    <link rel="stylesheet" href="{{ asset('meuc-design/navigation-groups.css') }}?v={{ filemtime(base_path('public/meuc-design/navigation-groups.css')) }}">
    <script src="{{ asset('meuc-design/administrative-menu.js') }}?v={{ filemtime(base_path('public/meuc-design/administrative-menu.js')) }}" defer></script>
    {{-- Colours come from Admin → Settings (theme_color_1 / theme_color_2); see App\Support\ThemePalette. --}}
    <style id="meuc-theme">{!! \App\Support\ThemePalette::fromSettings($global_setting_data)->frontCss() !!}
        :root { --meuc-campus-image: url("{{ asset(\App\Support\CampusPhoto::path()) }}"); }
    </style>
    <meta name="theme-color" content="{{ \App\Support\ThemePalette::hex(\App\Support\ThemePalette::fromSettings($global_setting_data)->tokens()['ink']) }}">
    @if($isOrganization??false)<script src="{{ asset('meuc-design/organization-chart.js') }}?v={{ filemtime(public_path('meuc-design/organization-chart.js')) }}" defer></script>@endif
    @if(($isOrganization??false)&&($documentMime??null)==='application/pdf')<script type="module" src="{{ asset('meuc-design/organization-pdf.js') }}?v={{ filemtime(public_path('meuc-design/organization-pdf.js')) }}"></script>@endif
    @if((request()->routeIs('institution_section')&&request()->route('section')==='faculty')||(request()->routeIs('institution_resource')&&isset($item)&&$item->kind==='faculty'))
    <link rel="stylesheet" href="{{ asset('meuc-design/faculty.css') }}?v={{ filemtime(public_path('meuc-design/faculty.css')) }}">
    <script src="{{ asset('meuc-design/faculty-cards.js') }}?v={{ filemtime(public_path('meuc-design/faculty-cards.js')) }}" defer></script>
    @endif
    @if(request()->routeIs('page_detail') && isset($page_detail) && $page_detail->legacy_page_id)<link rel="stylesheet" href="{{ asset('meuc-design/imported-pages.css') }}?v={{ filemtime(base_path('public/meuc-design/imported-pages.css')) }}">@endif
    @if(request()->routeIs('home'))
    <link rel="stylesheet" href="{{ asset('meuc-design/why-slider.css') }}?v={{ filemtime(base_path('public/meuc-design/why-slider.css')) }}">
    <script src="{{ asset('meuc-design/why-slider.js') }}?v={{ filemtime(base_path('public/meuc-design/why-slider.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('meuc-design/top-students.css') }}?v={{ filemtime(public_path('meuc-design/top-students.css')) }}">
    @if($chatEnabled)
    <link rel="stylesheet" href="{{ asset('meuc-design/home-chat.css') }}?v={{ filemtime(public_path('meuc-design/home-chat.css')) }}">
    <script src="{{ asset('meuc-design/home-chat.js') }}?v={{ filemtime(public_path('meuc-design/home-chat.js')) }}" defer></script>
    @endif
    @endif
    @if(request()->routeIs('home','departs'))
    <link rel="stylesheet" href="{{ asset('meuc-design/hero-slider.css') }}?v={{ filemtime(public_path('meuc-design/hero-slider.css')) }}">
    <script src="{{ asset('meuc-design/hero-slider.js') }}?v={{ filemtime(public_path('meuc-design/hero-slider.js')) }}" defer></script>
    @endif
    {{-- A few legacy pages attach handlers inside their content. Keep jQuery available to them. --}}
    <script src="{{ asset('dist-front/js/jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('new_assets/js/meuc-featured-playback.js') }}" defer></script>
    <script src="{{ asset('meuc-design/campus.js') }}?v={{ filemtime(public_path('meuc-design/campus.js')) }}" defer></script>
</head>
<body class="meuc-site {{ request()->routeIs('home') ? 'meuc-home' : 'meuc-inner' }}">
<a class="meuc-skip" href="#main-content">{{ $isEnglish ? 'Skip to content' : 'انتقل إلى المحتوى' }}</a>
<header class="meuc-header" id="header">
    @if($global_setting_data->top_bar_status === 'Show' || $localPreview)
    <div class="meuc-utility"><div class="meuc-container meuc-utility-inner">
        <span class="meuc-utility-place"><i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ $isEnglish ? 'Middle East University College · Baghdad, Iraq' : 'كلية الشرق الأوسط الجامعة · بغداد، العراق' }}</span>
        <div class="meuc-utility-links">
            <a href="{{ route('sis_home') }}"><i class="fas fa-user-graduate" aria-hidden="true"></i>{{ SIS_LABEL }}</a>
            <a class="meuc-hide-sm" href="https://accounts.google.com/signin/v2/identifier?continue=https%3A%2F%2Fmail.google.com%2Fmail%2F&amp;service=mail&amp;hd=meuc.edu.iq"><i class="fas fa-envelope" aria-hidden="true"></i>{{ $isEnglish ? 'College email' : 'البريد الجامعي' }}</a>
            <a class="meuc-hide-sm" href="https://erp.meuc.edu.iq/jobs"><i class="fas fa-briefcase" aria-hidden="true"></i>{{ jobs }}</a>
            @if((!$localPreview || \App\Support\OfficialContent::ready()) && $global_setting_data->top_bar_email_status === 'Show' && $global_setting_data->top_bar_email)<a class="meuc-hide-sm meuc-ltr" href="mailto:{{ $global_setting_data->top_bar_email }}"><i class="fas fa-at" aria-hidden="true"></i>{{ $global_setting_data->top_bar_email }}</a>@endif
            @if((!$localPreview || \App\Support\OfficialContent::ready()) && $global_setting_data->top_bar_tel)<a class="meuc-hide-sm meuc-ltr" href="tel:{{ $global_setting_data->top_bar_tel }}"><i class="fas fa-phone-alt" aria-hidden="true"></i>{{ $global_setting_data->top_bar_tel }}</a>@endif
        </div>
    </div></div>
    @endif
    <div class="meuc-container meuc-header-inner">
        <a class="meuc-brand" href="{{ route('home') }}" aria-label="{{ $global_web_name }} — {{ HOME }}">
            <img src="{{ asset('uploads/'.$global_setting_data->logo) }}" width="72" height="72" alt="">
            <span><strong>{{ $global_web_name }}</strong><small>{{ $isEnglish ? 'Baghdad · Iraq' : 'MIDDLE EAST UNIVERSITY COLLEGE' }}</small></span>
        </a>
        @include('front.layout.nav')
        <div class="meuc-header-actions">
            <form action="{{ route('front_language') }}" method="post" class="meuc-language">@csrf
                <input type="hidden" name="short_name" value="{{ $isEnglish ? 'ar' : 'en' }}">
                <button type="submit" lang="{{ $isEnglish ? 'ar' : 'en' }}"><span class="meuc-lang-long">{{ $isEnglish ? 'العربية' : 'English' }}</span><span class="meuc-lang-short">{{ $isEnglish ? 'عربي' : 'EN' }}</span></button>
            </form>
            <button class="meuc-icon-button meuc-search-toggle" id="search-toggle" aria-controls="meuc-search" aria-expanded="false" aria-label="{{ $isEnglish ? 'Search the website' : 'ابحث في الموقع' }}"><i class="fas fa-search" aria-hidden="true"></i><span class="meuc-search-hint" aria-hidden="true">{{ $isEnglish ? 'Search the website' : 'ابحث في الموقع' }}</span></button>
            <button class="meuc-menu-toggle meuc-icon-button" id="menu-toggle" aria-controls="meuc-navigation" aria-expanded="false"><span class="meuc-menu-lines" aria-hidden="true"></span><span class="sr-only">{{ $isEnglish ? 'Main menu' : 'القائمة الرئيسية' }}</span></button>
        </div>
    </div>
    <div id="meuc-search" class="meuc-search" hidden><form class="meuc-container" action="{{ route('search_result') }}" method="get" role="search">
        <label for="site-search">{{ $isEnglish ? 'What are you looking for?' : 'عن شنو تبحث؟' }}</label>
        <div><input id="site-search" name="text_item" type="search" placeholder="{{ $isEnglish ? 'Search news, departments and college pages…' : 'ابحث في الأخبار والأقسام وصفحات الكلية…' }}" required><button class="meuc-button" type="submit">{{ $isEnglish ? 'Search' : 'بحث' }}</button></div>
    </form></div>
</header>
<div class="meuc-menu-backdrop" id="menu-backdrop" hidden></div>
<main id="main-content" tabindex="-1">@yield('main_content')</main>
@include('front.layout.footer')
@if($chatEnabled)@include('front.partials.home-chat')@endif
<button type="button" class="meuc-to-top" id="meuc-to-top" aria-label="{{ $isEnglish ? 'Back to top' : 'العودة إلى الأعلى' }}"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
@include('front.layout.scripts')
@stack('scripts')
</body>
</html>
