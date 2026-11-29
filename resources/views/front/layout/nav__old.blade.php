@if(!session()->get('session_short_name'))
    @php
    $current_short_name = $global_short_name;
    @endphp
@else
    @php
    $current_short_name = session()->get('session_short_name');
    @endphp
@endif
@php
    $current_language_id = \App\Models\Language::where('short_name',$current_short_name)->first()->id;
@endphp
    
    <style>
        .navbar-light .navbar-nav .nav-link{
            font-size:14px !important;
            font-weight:bolder !important;
        }
    </style>

    <div class="container ">
        <div class="row " style="">
            <div class="col-md-12">
                <nav class="navbar navbar-expand-lg navbar-light ">
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <div class="col-12">

                            <ul class="navbar-nav mb-2 mb-lg-0 p-0">
                                <li class="nav-item" >
                                    <a style="background-color: #{{ $global_setting_data->theme_color_1 }}" class=" homepage main-nav nav-link {{ Request::is('/') ? 'active' : ''}}" aria-current="page" href="{{ route('home') }}">{{ HOME }}</a>
                                </li>
    
                                @if($page_data->about_status == 'Show')
                                    <li class="nav-item">
                                        <a class="main-nav nav-link {{ Request::is('about') ? 'active' : ''}}" aria-current="page" href="{{ route('about') }}" style="font-size:small;">{{ $page_data->about_title }}</a>
                                    </li>
                                @endif
    
                                <!--@if($page_data->faq_status == 'Show')-->
                                <!--<li class="nav-item">-->
                                <!--    <a class="main-nav nav-link {{ Request::is('faq') ? 'active' : ''}}" aria-current="page" href="{{ route('faq') }}" style="font-size:small;">{{ $page_data->faq_title }}</a>-->
                                <!--</li>-->
                                <!--@endif-->

                                @if($page_data->terms_status == 'Show')
                                <li class="nav-item">
                                    <a class=" main-nav nav-link {{ Request::is('terms-and-conditions') ? 'active' : ''}}" aria-current="page" href="{{ route('terms') }}" style="font-size:small;">{{ $page_data->terms_title }}</a>
                                </li>
                                @endif
    
                                <!--@if($page_data->faq_status == 'Show')-->
                                <!--<li class="nav-item">-->
                                <!--    <a class="main-nav nav-link {{ Request::is('contact') ? 'active' : ''}}" aria-current="page" href="{{ route('contact') }}" style="font-size:small;">{{ $page_data->contact_title }}</a>-->
                                <!--</li>-->
                                <!--@endif-->
                                
                                @if ($current_short_name === 'en')
                                <style>
                                    .dropdown-item{text-align: left !important}
                                    .dropdown-menu[data-bs-popper] {
                                        left:0 !important;
                                    }
                                </style>
                                @else
                                <style>
                                    .dropdown-item{text-align: right !important}
                                    .dropdown-menu[data-bs-popper] {
                                        right:0 !important;
                                    }
                                </style>
                                @endif
                                

                                
                                @foreach($global_categories as $item)                           
                                @if($current_language_id == $item->language_id)
                                <li class="nav-item dropdown">
                                    <a class="main-nav nav-link dropdown-toggle text-right" href="javscript:void;" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:small;">
                                    {{ $item->category_name }}
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                        @foreach($item->rSubCategory as $item2)
                                        <li><a class="dropdown-item " href="{{ route('category',$item2->id) }}" style="font-size:small;">  {{ $item2->sub_category_name }}</a></li>
                                        @endforeach
                                    </ul>
                                </li>
                                @endif
                                @endforeach
                                
                                
                                

                                <li class="nav-item dropdown">
                                    <a class="main-nav nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:medium;">
                                        {{EDU_DPT}}
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">

                                    @foreach ($global_edu_departs as $edu_departs )
                                        <li><a class="dropdown-item" href="{{ route('departs',$edu_departs->id) }}" style="font-size:medium;">{{ $current_short_name === 'en' ? $edu_departs->depart_title_en ?? '' : $edu_departs->depart_title  }}</a></li>
                                    @endforeach
                                       
                                        
                                    </ul>
                                </li>
                                
                                @if (count($global_mng_departs) > 0)
                                    <li class="nav-item dropdown">
                                        <a class="main-nav nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:medium;">
                                            {{MNG_DPT}}
                                        </a>
                                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                        @foreach ($global_mng_departs as $mng_departs )
                                        <li><a class="dropdown-item" href="{{ route('departs',$mng_departs->id) }}" style="font-size:medium;">{{ $current_short_name === 'en' ? $mng_departs->depart_title_en ?? '' : $mng_departs->depart_title  }}</a></li>
                                        @endforeach
                                        
                                            
                                        </ul>
                                    </li>
                                @endif
                                
                                
                                
                                 <li class="nav-item dropdown">
                                    <a class="main-nav nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:medium;">
                                    {{LECTURER_TITLE}}
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                        <li><a class="dropdown-item" href="https://elearn.almamonuc.edu.iq/" style="font-size:medium;">{{lect_profile}}</a></li>
                                        <li><a class="dropdown-item" href="https://elearn.almamonuc.edu.iq/showlectures" style="font-size:medium;">{{Study_lectures}}</a></li>
                                        <li><a class="dropdown-item" href="https://elearn.almamonuc.edu.iq/showvideos" style="font-size:medium;">{{Study_videos}}</a></li>
                                        <li><a class="dropdown-item" href="https://elearn.almamonuc.edu.iq/showresearchs" style="font-size:medium;">{{Research_outcomes}}</a></li>
                                        <li>
                                          <a class="dropdown-item" href="https://accounts.google.com/signin/v2/identifier?continue=https%3A%2F%2Fmail.google.com%2Fmail%2F&service=mail&hd=almamonuc.edu.iq&sacu=1&flowName=GlifWebSignIn&flowEntry=AddSession" style="font-size:medium;"> {{email}}</a>
                                        </li>
                                        
                                    </ul>
                                </li>
                                
                                
                                
                                <li class="nav-item dropdown">
                                    <a class="main-nav nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:medium;">
                                    {{students}}
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                        <li>
                                          <a class="dropdown-item" href="https://accounts.google.com/signin/v2/identifier?continue=https%3A%2F%2Fmail.google.com%2Fmail%2F&service=mail&hd=almamonuc.edu.iq&sacu=1&flowName=GlifWebSignIn&flowEntry=AddSession" style="font-size:medium;"> {{email}}</a>
                                        </li>
                                        <li>
                                          <a class="dropdown-item" href="https://classroom.google.com/" style="font-size:medium;">{{e_learn}}</a>
                                        </li>
                                        <li><a class="dropdown-item" href="https://almamonuc.edu.iq/news-detail/219" style="font-size:medium;">{{time_table}}</a></li>
                                        <li><a class="dropdown-item" href="https://almamonuc.edu.iq/news-detail/220" style="font-size:medium;">{{stu_instructions}}</a></li>
                                        <li><a class="dropdown-item" href="https://almamonuc.edu.iq/news-detail/198" style="font-size:medium;">{{top_stu}}</a></li>
                                        <li><a class="dropdown-item" href="https://almamonuc.edu.iq/news-detail/222" style="font-size:medium;">{{daleel}}</a></li>
                                        <li><a class="dropdown-item" href="https://almamonuc.edu.iq/news-detail/223" style="font-size:medium;">{{daleel_accept}}</a></li>
                                    </ul>
                                </li>
                                
                                <li class="nav-item">
                                    <a class="main-nav nav-link " aria-current="page" href="https://almamonuc.edu.iq/graduates" style="font-size:medium;">{{graduates}}</a>
                                </li>
                                
                                <li class="nav-item">
                                    <a class="main-nav nav-link " aria-current="page" href="https://journal.almamonuc.edu.iq/index.php/jac" style="font-size:medium;">{{majalaah}}</a>
                                </li>
                                
                                <li class="nav-item">
                                    <a class="main-nav nav-link " aria-current="page" href="https://library.almamonuc.edu.iq/" style="font-size:medium;">{{library}}</a>
                                </li>
                                
                                
                                <li class="nav-item">
                                    <a class="main-nav nav-link " aria-current="page" href="https://almamonuc.edu.iq/bologna" style="font-size:medium;">{{bologna}}</a>
                                </li>
                                
                                <li class="nav-item dropdown">
                                    <a class="main-nav nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:medium;">
                                    {{ GALLERY }}
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                                        <li><a class="dropdown-item" href="{{ route('photo_gallery') }}" style="font-size:medium;">{{ PHOTO_GALLERY }}</a></li>
                                        <li><a class="dropdown-item" href="{{ route('video_gallery') }}" style="font-size:medium;">{{ VIDEO_GALLERY }}</a></li>
                                    </ul>
                                </li>
                                
        
                                <li class="nav-item">
        
                                <form action="{{ route('front_language') }}" method="post" id="lang_form" >
                                 @csrf
                                            <input type="hidden" name="short_name" value="{{$current_short_name === 'en' ? 'ar' : 'en' }}" >
                                           <a style="cursor: pointer;" class="nav-link" onclick="getElementById('lang_form').submit(); " >{{$current_short_name === 'en' ? 'عربي' : 'English' }}</a>
                                       </form>
        
                                </li>
                                
                            </ul>

                        </div>
                       

                      <div class="col-6">
                            <div class=" d-flex justify-content-end">
                                <ul class="navbar-nav mb-2 mb-lg-0 p-0">
                                    
                                </ul>
                            </div>
                            
                        </div> 
                        
                    </div>
                </nav>
            </div>
        </div>
    </div>
