<nav id="meuc-navigation" class="meuc-navigation" aria-label="{{ $isEnglish ? 'Main navigation' : 'التنقل الرئيسي' }}">
    <div class="meuc-mobile-nav-title">{{ $isEnglish ? 'Explore the college' : 'تعرّف على كليتك' }}</div>
    <ul class="meuc-nav-list">
        <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ HOME }}</a></li>
        @if($page_data && $page_data->about_status === 'Show')<li><a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>{{ $page_data->about_title }}</a></li>@endif
        @if($global_edu_departs->isNotEmpty())
        <li><details class="meuc-nav-group"><summary>{{ EDU_DPT }}</summary><ul class="meuc-dropdown meuc-dropdown-wide">
            @foreach($global_edu_departs as $depart)@include('front.layout.partials.nav_depart_item', ['depart'=>$depart])@endforeach
        </ul></details></li>
        @endif
        @if($global_mng_departs->isNotEmpty())
        <li><details class="meuc-nav-group meuc-administrative-nav" data-department-menu><summary>{{ MNG_DPT }}</summary>
            @include('front.layout.partials.administrative_nav')
        </details></li>
        @endif
        <li><details class="meuc-nav-group" data-faculty-menu><summary>{{ LECTURER_TITLE }}</summary><ul class="meuc-dropdown">
                @if(array_key_exists('faculty',\App\Support\InstitutionCatalog::sections()))<li><a href="{{ route('institution_section','faculty') }}">{{ lect_profile }}</a></li>@endif
                <li><a href="{{ array_key_exists('lectures',\App\Support\InstitutionCatalog::sections()) ? route('institution_section','lectures') : 'https://academic.meuc.edu.iq/showlectures' }}">{{ Study_lectures }}</a></li>
                <li><a href="https://academic.meuc.edu.iq/showvideos">{{ Study_videos }}</a></li>
                <li><a href="https://academic.meuc.edu.iq/showresearchs">{{ Research_outcomes }}</a></li>
                <li><a href="https://accounts.google.com/signin/v2/identifier?continue=https%3A%2F%2Fmail.google.com%2Fmail%2F&amp;service=mail&amp;hd=meuc.edu.iq">{{ email }}</a></li>
                @unless($isEnglish)<li><a href="https://meuc.edu.iq/uploads/file_upload_1730763618.pdf">تعليمات الترقيات العلمية</a></li>@endunless
            </ul></details></li>
        <li><details class="meuc-nav-group meuc-student-nav" data-student-menu><summary>{{ $isEnglish ? 'Student affairs' : 'شؤون الطلبة' }}</summary>
            @include('front.layout.partials.student_nav')
        </details></li>
        @if($page_data && $page_data->faq_status === 'Show')<li><a href="{{ route('faq') }}" @if(request()->routeIs('faq')) aria-current="page" @endif>{{ $page_data->faq_title }}</a></li>@endif
        @if($global_categories->isNotEmpty())
        <li><details class="meuc-nav-group"><summary>{{ $isEnglish ? 'News' : 'الأخبار' }}</summary><ul class="meuc-dropdown">
            @foreach($global_categories as $category)
                @foreach($category->rSubCategory->where('show_on_menu','Show') as $subcategory)
                <li><a href="{{ route('category',$subcategory->id) }}">{{ $isEnglish ? ($subcategory->sub_category_name_en ?: $subcategory->sub_category_name) : $subcategory->sub_category_name }}</a></li>
                @endforeach
            @endforeach
        </ul></details></li>
        @endif
        <li><details class="meuc-nav-group"><summary>{{ $isEnglish ? 'More' : 'المزيد' }}</summary><ul class="meuc-dropdown meuc-dropdown-end">
            <li><a href="{{ route('institution_directory') }}">{{ $isEnglish ? 'College directory and services' : 'دليل الكلية وخدماتها' }}</a></li>
            @if(array_key_exists('programmes',\App\Support\InstitutionCatalog::sections()))<li><a href="{{ route('institution_section','programmes') }}">{{ \App\Support\InstitutionCatalog::sections()['programmes'][$isEnglish?1:0] }}</a></li>@endif

            @if(array_key_exists('repository',\App\Support\InstitutionCatalog::sections()))<li><a href="{{ route('institution_section','repository') }}">{{ \App\Support\InstitutionCatalog::sections()['repository'][$isEnglish?1:0] }}</a></li>@endif

            <li><a href="{{ route('institution_help') }}">{{ $isEnglish ? 'Electronic enquiries' : 'الاستعلامات الإلكترونية' }}</a></li>

            <li><a href="{{ route('album_gallery') }}">{{ PHOTO_GALLERY }}</a></li>
            <li><a href="{{ route('video_gallery') }}">{{ VIDEO_GALLERY }}</a></li>
            @if($page_data && $page_data->contact_status === 'Show')<li><a href="{{ route('contact') }}">{{ $page_data->contact_title }}</a></li>@endif
            <li><a href="https://erp.meuc.edu.iq/jobs">{{ jobs }}</a></li>
        </ul></details></li>
    </ul>
    <a class="meuc-mobile-nav-bottom" href="{{ route('contact') }}"><i class="fas fa-headset" aria-hidden="true"></i>{{ $isEnglish ? 'We are here to help' : 'نحن هنا لمساعدتك' }}</a>
</nav>
