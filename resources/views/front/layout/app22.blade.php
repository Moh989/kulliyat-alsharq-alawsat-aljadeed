@if(!session()->get('session_short_name'))
    @php
        $current_short_name = $global_short_name;
    @endphp
@else
    @php
        $current_short_name = session()->get('session_short_name');
    @endphp
@endif

<!DOCTYPE html>
<html lang="{{ $current_short_name }}" dir="{{ $current_short_name === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
    <meta http-equiv="content-type" content="text/html; charset=UTF-8"/>
    
    <!-- Dynamic Title and Meta Tags -->
    <title>@yield('page_title', $global_web_name)</title>
    <meta name="description" content="@yield('meta_description', $global_web_name)" />
    <meta name="keywords" content="كلية, الشرق, الاوسط, الجامعة, تعليم, عراق" />
    <meta name="author" content="{{ $global_web_name }}" />
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="@yield('og_title', $global_web_name)" />
    <meta property="og:description" content="@yield('og_description', $global_web_name)" />
    <meta property="og:image" content="@yield('og_image', asset('uploads/' . $global_setting_data->favicon))" />
    <meta property="og:url" content="{{ url()->current() }}" />
    <meta property="og:type" content="website" />
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('twitter_title', $global_web_name)">
    <meta name="twitter:description" content="@yield('twitter_description', $global_web_name)">
    <meta name="twitter:image" content="@yield('twitter_image', asset('uploads/' . $global_setting_data->favicon))">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('uploads/' . $global_setting_data->favicon) }}">
    
    <!-- Stylesheets -->
    @include('front.layout.styles')
    @include('front.layout.color-styles')
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    
     <style>
        .main-text img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: contain;
            display: block;
        }
  </style>
</head>

@php
    $current_lang_id = \App\Models\Language::where('short_name', $current_short_name)->first()->id;
    $page_data = \App\Models\Page::where('language_id', $current_lang_id)->first();
@endphp

<body class="tm-container-1340px has-side-panel side-panel-right">
    @if($global_setting_data->top_bar_status == 'Show')
        <div class="website-menu d-none d-md-block">
            <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                            <div class="col-6">
                                <ul class="navbar-nav mb-2 mb-lg-0 p-0">
                                    <li class="nav-item">
                                        <span class="contact-phone nav-link">
                                            <i class="fa fa-phone font-icon sm-display-block"></i> Tel: {{ $global_setting_data->top_bar_tel }}
                                        </span>
                                    </li>
                                    @if ($global_setting_data->top_bar_email_status == 'Show')
                                        <li class="nav-item">
                                            <span class="contact-email nav-link">
                                                <i class="fa fa-envelope font-icon sm-display-block"></i> {{ $global_setting_data->top_bar_email }}
                                            </span>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                            <div class="col-6">
                                <div class="d-flex justify-content-end">
                                    @if ($global_setting_data->top_bar_social_media_status == 'Show')
                                        <ul class="navbar-nav mb-2 mb-lg-0 p-0">
                                            <li class="nav-item d-flex flex-row">
                                                <a target="_blank" class="nav-link" href="https://facebook.com/{{ $global_setting_data->top_bar_facebook }}">
                                                    <i class="fab fa-facebook"></i>
                                                </a>
                                                <a target="_blank" class="nav-link" href="https://www.instagram.com/{{ $global_setting_data->top_bar_instagram }}">
                                                    <i class="fab fa-instagram"></i>
                                                </a>
                                                <a target="_blank" class="nav-link" href="https://www.youtube.com/{{ $global_setting_data->top_bar_youtube }}">
                                                    <i class="fab fa-youtube"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Preloader -->
    <div id="preloader">
        <div id="spinner">
            <div class="preloader-dot-loading">
                <div class="cssload-loading"><i></i><i></i><i></i><i></i></div>
            </div>
        </div>
        <div id="disable-preloader" class="btn btn-default btn-sm bg-white-f5">Disable Preloader</div>
    </div>
    <div class="side-panel-body-overlay"></div>
    
    <div id="wrapper" class="clearfix">
    <!-- Header -->
<header id="header" class="header header-layout-type-header-2rows" style="padding-bottom:12px; padding-top:0px; direction: {{ $current_short_name === 'ar' ? 'rtl' : 'ltr' }}">
    <div class="header-nav tm-enable-navbar-hide-on-scroll">
        <div class="header-nav-wrapper navbar-scrolltofixed">
            <div class="menuzord-container header-nav-container">
                <div class="container position-relative">
                    <div class="row header-nav-col-row align-items-center flex-nowrap">
                        
                        {{-- ?????? ???? ?????? --}}
                        <div class="col-auto align-self-center" style="padding:0; flex-shrink: 0;">
                            <a class="menuzord-brand site-brand" href="{{ route('home') }}">
                                <div class="d-flex flex-row align-items-center" style="display: flex !important;">
                                    <img src="{{ asset('uploads/' . $global_setting_data->logo) }}" alt="" style="max-height: 55px;">
                                    <h4 class="logo_title fw-bold" style="margin:0 8px; color: #{{ $global_setting_data->theme_color_1 }};">
                                        {{ $global_web_name }}
                                    </h4>
                                </div>
                            </a>
                        </div>
                        
                        {{-- ??????? --}}
                        <div class="col align-self-center" style="padding:0; flex-grow: 1;">
                            @include('front.layout.nav')
                        </div>
                        
                        {{-- ?????? ????? --}}
                        <div class="col-auto align-self-center nav-side-icon-parent" style="flex-shrink: 0;">
                            <ul class="list-inline nav-side-icon-list mb-0">
                                <li class="hidden-mobile-mode">
                                    <a href="#" id="top-nav-search-btn">
                                        <i class="search-icon fa fa-search"></i>
                                    </a>
                                </li>
                            </ul>
                            <div id="top-nav-search-form" class="clearfix">
                                <form action="{{ route('search_result') }}" method="post">
                                    @csrf
                                    <input type="text" name="text_item" placeholder="Type and Press Enter..." autocomplete="off" />
                                </form>
                                <a href="#" id="close-search-btn">
                                    <i class="fa fa-times"></i>
                                </a>
                            </div>
                        </div>
                        
                    </div>
                    
                    {{-- Legacy main content --}}
        
        <!-- Main Content -->
        @yield('main_content')
        <!-- End Main Content -->
        
        <!-- Footer -->
        <footer id="footer" class="footer bg-dark pb-0" dir="{{ $current_short_name === 'ar' ? 'rtl' : 'ltr' }}">
            <div class="footer-widget-area">
                <div class="container">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="item">
                                <div style="width: 100%">
                                    <iframe width="400" height="300" frameborder="0" scrolling="no" marginheight="0" marginwidth="0" 
                                            src="https://maps.google.com/maps?width=100%25&amp;height=600&amp;hl=en&amp;q=%D8%A8%D8%BA%D8%AF%D8%A7%D8%AF%20%D8%8C%20%D9%83%D9%84%D9%8A%D8%A9%20%D8%A7%D9%84%D8%B4%D8%B1%D9%82%20%D8%A7%D9%88%D8%B3%D8%B7%20+(%D9%83%D9%84%D9%8A%D8%A9%20%D8%A7%D9%84%D8%B4%D8%B1%D9%82%20%D8%A7%D9%88%D8%B3%D8%B7%20%D8%AC%D8%A7%D9%85%D8%B9%D8%A9)&amp;t=&amp;z=15&amp;ie=UTF8&amp;iwloc=B&amp;output=embed">
                                    </iframe>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="item">
                                <h2 class="heading text-light">{{ FOOTER_COL_2_HEADING }}</h2>
                                <ul class="useful-links">
                                    <li><a href="{{ route('home') }}">{{ HOME }}</a></li>
                                    @if($page_data->terms_status == 'Show')
                                        <li><a href="{{ route('terms') }}">{{ $page_data->terms_title }}</a></li>
                                    @endif
                                    @if($page_data->faq_status == 'Show')
                                        <li><a href="{{ route('faq') }}" style="font-size:small;">{{ $page_data->faq_title }}</a></li>
                                    @endif
                                    @if($page_data->privacy_status == 'Show')
                                        <li><a href="{{ route('privacy') }}">{{ $page_data->privacy_title }}</a></li>
                                    @endif
                                    <li><a href="https://meuc.edu.iq/uploads/file_upload_1728075793.png">{{ org_str }}</a></li>
                                    @if($page_data->contact_status == 'Show')
                                        <li><a href="{{ route('contact') }}">{{ $page_data->contact_title }}</a></li>
                                    @endif
                                    <li><a href="https://meuc.edu.iq/page-detail/64">{{ related_site }}</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="item">
                                <h2 class="heading text-light">{{ FOOTER_COL_3_HEADING }}</h2>
                                <div class="list-item">
                                    <div class="left">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="right">
                                        {{ FOOTER_ADDRESS }}
                                    </div>
                                </div>
                                <div class="list-item">
                                    <div class="left">
                                        <i class="far fa-envelope"></i>
                                    </div>
                                    <div class="right">
                                        {{ $global_setting_data->top_bar_email }}
                                    </div>
                                </div>
                                <div class="list-item">
                                    <div class="left">
                                        <i class="fas fa-phone-alt"></i>
                                    </div>
                                    <div class="right">
                                        {{ $global_setting_data->top_bar_tel }}
                                    </div>
                                </div>
                                <ul class="social">
                                    <li><a target="_blank" href="https://facebook.com/{{ $global_setting_data->top_bar_facebook }}"><i class="fab fa-facebook"></i></a></li>
                                    <li><a target="_blank" href="https://www.instagram.com/{{ $global_setting_data->top_bar_instagram }}"><i class="fab fa-instagram"></i></a></li>
                                    <li><a target="_blank" href="https://www.youtube.com/{{ $global_setting_data->top_bar_youtube }}"><i class="fab fa-youtube"></i></a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="item">
                                <h2 class="heading text-light">{{ FOOTER_COL_4_HEADING }}</h2>
                                <p>{{ NEWSLETTER_TEXT }}</p>
                                <form action="{{ route('subscribe') }}" method="post" class="form_subscribe_ajax">
                                    @csrf
                                    <div class="form-group">
                                        <input type="text" name="email" class="form-control" placeholder="{{ EMAIL_ADDRESS }}">
                                        <span class="text-danger error-text email_error"></span>
                                    </div>
                                    <div class="form-group">
                                        <input type="submit" class="btn btn-primary" value="{{ SUBSCRIBE_NOW }}">
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="footer-bottom mt-5 mb-0" data-tm-bg-color="#2A2A2A">
                    <div class="container">
                        <div class="row pt-20 pb-20">
                            <div class="col-sm-6">
                                <div class="footer-paragraph">
                                    {{ $global_web_name }} © <span id="current-year"></span>
                                </div>
                                <script>
                                    document.getElementById('current-year').textContent = new Date().getFullYear();
                                </script>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
        <a class="scrollToTop" href="#"><i class="fa fa-angle-up"></i></a>
        @include('front.layout.scripts_footer')
    </div>
    <!-- End Wrapper -->
    
    <!-- Footer Scripts -->
    @include('front.layout.scripts')
</body>
</html>
