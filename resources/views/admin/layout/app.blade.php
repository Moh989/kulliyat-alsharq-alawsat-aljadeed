<!DOCTYPE html>
<html lang="ar" dir="rtl" >
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1" name="viewport">

    <link rel="icon" href="{{ asset('uploads/'.($global_setting_data->favicon ?? 'favicon.png')) }}">
    <title>@yield('heading', 'لوحة الإدارة') · كلية الشرق الأوسط الجامعة</title>


    @include('admin.layout.styles')

    @include('admin.layout.scripts')
    
    <style>
        body{
            font-family: 'Cairo', sans-serif ;
        }
    </style>
     <link href="{{asset('css/app.css')}}?v=20261126-editorial" rel="stylesheet">
     <style id="meuc-admin-theme">{!! \App\Support\ThemePalette::fromSettings($global_setting_data)->adminCss() !!}</style>
     <link rel="stylesheet" href="{{ asset('meuc-design/admin-shell.css') }}?v={{ filemtime(base_path('public/meuc-design/admin-shell.css')) }}">
     @if(request()->routeIs('admin_content_links*'))
     <link rel="stylesheet" href="{{ asset('meuc-design/admin-important-links.css') }}?v={{ filemtime(public_path('meuc-design/admin-important-links.css')) }}">
     <script src="{{ asset('meuc-design/admin-important-links.js') }}?v={{ filemtime(public_path('meuc-design/admin-important-links.js')) }}" defer></script>
     @endif
     @if(request()->routeIs('admin_faculty*'))
     <link rel="stylesheet" href="{{ asset('meuc-design/admin-faculty.css') }}?v={{ filemtime(public_path('meuc-design/admin-faculty.css')) }}">
     <script src="{{ asset('meuc-design/admin-faculty.js') }}?v={{ filemtime(public_path('meuc-design/admin-faculty.js')) }}" defer></script>
     @endif
</head>

<body class="meuc-admin" data-content-image-endpoint="{{ route('admin_content_image_upload') }}">
<a class="admin-skip-link" href="#admin-main">انتقل إلى المحتوى</a>
@php($adminNavigation = \App\Support\AdminNavigation::groups(auth('admin')->user()->user_type, auth('admin')->user()->depart_id))
<div id="app">
    <div class="main-wrapper">
        
        @include('admin.layout.nav')

        @include('admin.layout.sidebar')        

        <button class="admin-menu-backdrop" type="button" aria-label="إغلاق القائمة" data-admin-menu-close tabindex="-1" hidden></button>
        <main class="main-content" id="admin-main" tabindex="-1">
            <section class="section">
                <div class="section-header justify-content-between">
                    <div class="admin-page-heading"><a class="admin-breadcrumb" href="{{ route('admin_home') }}">لوحة الإدارة</a><h1>@yield('heading')</h1></div>
                    <div class="admin-page-actions">
                        @yield('button')
                    </div>
                </div>

                @yield('main_content')


            </section>
        </main>

    </div>
</div>

@include('admin.layout.scripts_footer')
<script src="{{ asset('meuc-design/admin-content.js') }}?v=20261126-faculty" defer></script>
<script src="{{ asset('meuc-design/editorial.js') }}?v=20261126" defer></script>
<script src="{{ asset('meuc-design/admin-shell.js') }}?v={{ filemtime(base_path('public/meuc-design/admin-shell.js')) }}" defer></script>


@if($errors->any())
    @foreach($errors->all() as $error)
        <script>
            iziToast.error({
                title: '',
                position: 'topRight',
                message: '{{ $error }}',
            });
        </script>
    @endforeach
@endif

@if(session()->get('error'))
    <script>
        iziToast.error({
            title: '',
            position: 'topRight',
            message: '{{ session()->get('error') }}',
        });
    </script>
@endif

@if(session()->get('success'))
    <script>
        iziToast.success({
            title: '',
            position: 'topRight',
            message: '{{ session()->get('success') }}',
        });
    </script>
@endif

</body>
</html>
