@if(!session()->get('session_short_name'))
    @php
    $current_short_name = $global_short_name;
    @endphp
@else
    @php
    $current_short_name = session()->get('session_short_name');
    @endphp
@endif

@extends('front.layout.app')

@section('main_content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.12.0-2/css/all.min.css">
<style>

.block-link {
    display: block;
    text-decoration: none;
    color: inherit;
    cursor: pointer;
}

.block-link:hover {
    background-color: #f9f9f9; /* Example hover effect */
}

  /* NEW Tag Styles */
.new-tag {
  position: absolute;
  top: 10px;
  left: 10px;
  background-color: #ff5a5f;
  color: #fff;
  font-size: 12px;
  font-weight: bold;
  padding: 5px 10px;
  border-radius: 4px;
  animation: pulse 1s infinite;
}

/* Animation */
@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.1);
  }
}

</style>           

<div class="main-content-area">

    <!-- Section: Home -->
    <section class="" style="min-height: 90vh; margin-top:-16px; z-Index:0" >

        <div class="swiper mySwiper" style="height: 90vh; margin-top:-16px">
          <div class="swiper-wrapper">
            <div class="swiper-slide">
              <img src="{{asset(\App\Support\CampusPhoto::path())}}" />
              {{-- <h2 class="text-white text-uppercase font-weight-700 fs-1 text-shadow mb-5 " style="font-size: 3vw; margin-top:80px " >{{$global_web_name}}<span class="text-theme-colored1"></span></h2>
            	<p class="fs-3 text-white fw-4 lh-lg font-weight-700" style="font-size: 2vw">{{WELCOME1}}<br>  {{WELCOME2}}</p>
            	<a class="btn btn-colored btn-theme-colored1 btn-flat mt-25" href="{{ route('faq') }}" >{{REGISTER_INFO}}</a> --}}
              <div class="slide-title fs-1 fw-bold" style="bottom:60vh" >{{$global_web_name}}</div>
              <div class="slide-title" style="bottom:50vh" >{{WELCOME1}}</div>
              <div class="slide-title" style="bottom:40vh">{{WELCOME2}}</div>
            
            </div>
            
            <style>
                .swiper-slide {
                    position: relative;
                }
                
                .swiper-slide .slide-title {
                    position: absolute;
                    bottom: 15%; /* Moved higher */
                   
                    color: white;
                    padding: 15px;
                    font-size: 22px !important;
                    line-height: 1.4;
                    text-align: center;
                    z-index: 2;
                    text-shadow: 2px 2px 4px rgba(0,0,0,0.5); /* Added for better readability */
                }
                
                @media screen and (max-width: 768px) {
                    .swiper-slide .slide-title {
                        bottom: 15%; /* Slightly adjusted for mobile */
                        font-size: 16px !important;
                        padding: 10px;
                        line-height: 1.2;
                    }
                }
                
                @media screen and (max-width: 480px) {
                    .swiper-slide .slide-title {
                        bottom: 15%;
                        font-size: 16px !important;
                        padding: 8px;
                    }
                }
            
                .gradient-overlay {
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    height: 100%;
                    background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.7));
                    z-index: 1;
                }
            </style>
            
            @php $i=0; @endphp
            @foreach($slider_post_data as $item)
                @php $i++; @endphp                                
                @if($i>$setting_data->news_ticker_total)
                    @break
                @endif
                <div class="swiper-slide">
                    <a href="{{ route('news_detail',$item->id) }}">
                        <img src="{{ asset('uploads/'.$item->post_photo) }}" />
                        <div class="gradient-overlay"></div>
                        <div class="slide-title">{{ $current_short_name === "ar" ? Str::limit($item->post_title, 80) : Str::limit($item->post_title_en, 80) }}</div>
                    </a>
                </div>
            @endforeach

            <!--@php $i=0; @endphp-->
            <!--@foreach($slider_post_data as $item)-->
            <!--    @php $i++; @endphp                                -->
            <!--    @if($i>$setting_data->news_ticker_total)-->
            <!--        @break-->
            <!--    @endif-->
            <!--    <div  class="swiper-slide">-->
            <!--      <a href="{{ route('news_detail',$item->id) }}">-->
            <!--        <img href="{{ route('news_detail',$item->id) }}" src="{{ asset('uploads/'.$item->post_photo) }}" />-->
                     <!-- Gradient overlay -->
            <!--        <div class="gradient-overlay"></div>-->
            <!--        <div class="slide-title">{{ $current_short_name === "ar" ? Str::limit($item->post_title, 100) : Str::limit($item->post_title_en,100) }}</div>-->
            <!--      </a>-->
                  
            <!--    </div>-->
            <!--</a>-->
            <!--@endforeach-->

            
          </div>
          <!-- Navigation buttons -->
          <div class="my-custom-next"></div>
          <div class="my-custom-prev"></div>
          {{-- <div class="swiper-button-next"></div>
          <div class="swiper-button-prev"></div> --}}
          <!-- Pagination -->
          <div class="swiper-pagination"></div>

      </div>
    </section>

    


    <!-- Section: Counters -->
    <section class="" style="margin-top: -100px" >
      <div class="container pt-0 pb-0">
        <div class="section-content">
          <div class="row d-flex justify-content-center align-items-center g-0 ">
            <div class="col-sm-12 col-md-6 col-lg-3 col-xl-2">
              
            	<div data-tm-bg-color="#14276D" >
                <div class="text-center pt-40 pb-30">
                  <i class="fa fa-users text-white font-36 mb-10"></i>
                  <h2 data-animation-duration="2000" data-value="{{$api_analysis_data['students_count']}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                  <h4 class="text-uppercase mt-20"><a href="#" class="text-white">{{STU_COUNT}}</a></h4>
                </div>
              </div>
            </div>
            
            <div class="col-sm-12 col-md-6 col-lg-3 col-xl-2">
              
            	<div data-tm-bg-color="#162D7C" >
                <div class="text-center pt-40 pb-30">
                  <i class="fa fa-user-friends text-white font-36 mb-10"></i>
                  <h2 data-animation-duration="2000" data-value="{{$api_analysis_data['new_students_count']}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                  <h4 class="text-uppercase mt-20"><a href="#" class="text-white">{{STU_COUNT_NEW}}</a></h4>
                </div>
              </div>
            </div>
            
            <div class="col-sm-12 col-md-6 col-lg-3 col-xl-2">
            	<div data-tm-bg-color="#2A3F85" >
                <div class="text-center pt-40 pb-30">
                  <i class="fa fa-user-tie text-white font-36 mb-10"></i>
                  <h2 data-animation-duration="2000" data-value="{{$api_analysis_data['instructors_count']}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                  <h4 class="text-uppercase mt-20"><a href="#" class="text-white">{{LECTURER_COUNT}}</a></h4>
                </div>
              </div>
            </div>

            <div class="col-sm-12 col-md-6 col-lg-3 col-xl-2">
            	<div data-tm-bg-color="#394E9A" >
                <div class="text-center pt-40 pb-30">
                  <i class="fa fa-university text-white font-36 mb-10"></i>
                  <h2 data-animation-duration="2000" data-value="{{$api_analysis_data['departments_count']}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                  <h4 class="text-uppercase mt-20"><a href="#" class="text-white">{{SECTION_COUNT}}</a></h4>
                </div>
              </div>
            </div>

            <div class="col-sm-12 col-md-6 col-lg-3 col-xl-2">
            	<div data-tm-bg-color="#4E65B0" >
                <div class="text-center pt-40 pb-30">
                  <i class="fa fa-vials text-white font-36 mb-10"></i>
                  <h2 data-animation-duration="2000" data-value="{{$api_analysis_data['labs_count']}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                  <h4 class="text-uppercase mt-20"><a href="#" class="text-white">{{LAB_COUNT}}</a></h4>
                </div>
              </div>
            </div>
            

            

            
          </div>
        </div>
      </div>
    </section>

    <!-- Section: Why Choose Us -->
    <section class="mt-60">
      <div class="container pb-60">
        <div class="section-title text-center">
          <div class="row justify-content-md-center">
            <div class="col-md-6">
              <h2 class="text-uppercase mt-0 line-height-1">{{WHY_TITLE}} {{$global_web_name}}</h2>
              {{-- <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit. Rem autem voluptatem obcaecati! ipsum dolor sit Rem autem voluptatem obcaecati</p> --}}
            </div>
          </div>
        </div>
        <div class="section-content">
          @if ($current_short_name === 'en')
            {!!$global_setting_data->ranking_overview_text_en!!}
          @else
              {!!$global_setting_data->ranking_overview_text!!}
          @endif
        </div>
      </div>
    </section>

    <!-- Section: News -->
    <section class="bg-silver-light">
      @foreach($sub_category_data as $item)
      <div class="container">
        
        <div class="section-title text-center">
          <div class="row">
          	<div class="col"></div>
            <div class="col-md-8">
              <div class="mb-5">
                <div class="tm-sc tm-sc-section-title section-title">
                  <div class="title-wrapper">
                    <h2 class="text-uppercase ">{{ $current_short_name === "ar" ? $item->sub_category_name : $item->sub_category_name_en }}</h2>
                  </div>
                </div>
              </div>
            </div>
            <div class="col"></div>
          </div>
        </div>


        

          <div class="section-content">
            <div class="row">
              <div class="col-lg-12">
                <div class="owl-carousel tm-owl-carousel-4col" data-dots="true" data-loop="false" dir="{{$current_short_name === "ar" ? "rtl" : "ltr"}}" >
                  @php
                      $delay = 0.3; // Initial delay in seconds
                  @endphp
                  @foreach($item->rPost as $single)
                  <a href="{{ route('news_detail',$single->id) }}" 
                    class="wow fadeInRight" 
                    data-wow-duration="1s" 
                    data-wow-delay="{{ $delay }}s" 
                    style="visibility: visible; animation-duration: 0.5s; animation-delay: {{ $delay }}s;">
                      <div class="campaign bg-white mb-30 shadow-sm">
                        <div class="thumb">
                          {{-- <img src="{{ asset('uploads/'.$single->post_photo) }}" alt="{{ $single->post_title }}" class="img-fullwidth"> --}}
                          <img src="{{ file_exists(public_path('uploads/' . $single->post_photo)) ? asset('uploads/' . $single->post_photo) : asset('uploads/default.png') }}" alt="{{ $single->post_title }}" class="img-fluid bg-light" style="height:200px; width:100%; object-fit: cover;" >
                        </div>
                        <div class="campaign-details clearfix p-15 pt-10 pb-15" style="min-height: 150px" >
                          @php
                            $ts = strtotime($single->created_at);
                            $updated_date = date('d F, Y',$ts);
                          @endphp
                          <p class="m-0 text-gray">{{ $updated_date }} </p>
                          <h6 class=" font-weight-500 mb-15 text-justify">{{ $current_short_name === "ar" ? Str::limit($single->post_title, 100) : Str::limit($single->post_title_en,100) }}</h6>
                        </div>
                      </div>
                    </a>
                    @php
                      $delay += 0.5; // Increase delay for the next item
                  @endphp
                  @endforeach
                </div>
              </div>
            </div>
          </div>

        
      </div>
      @endforeach
      
    </section>

    <!-- Section: Links -->
    @php
      $delay2 = 0.3; // Initial delay for links_data in seconds
    @endphp

    @if(count($links_data) > 0 || count($upload_center_data) > 0)
    <section class="layer-overlay overlay-theme-colored2-8 bg-no-repeat bg-pos-center-center" data-tm-bg-img="{{asset('new_assets/images/v1/texture.jpg')}}">
      <div class="container pt-50 pb-50">
        <div class="section-content">
          <div class="container">
            <div class="section-title text-center mb-4">
              <div class="row justify-content-md-center">
                <div class="col-md-6">
                  <h2 class="text-uppercase mt-0 line-height-1">{{LINKS}}</h2>
                  {{-- <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit. Rem autem voluptatem obcaecati! ipsum dolor sit Rem autem voluptatem obcaecati</p> --}}
                </div>
              </div>
            </div>
            
            <div class="row justify-content-around">

              <div class="col-md-6 col-lg-2 col-xl-2 bg-white rounded-3 m-2 funfact-item-container wow fadeInUp" 
                  data-wow-duration="1s" 
                  data-wow-delay="{{ $delay2 }}s" 
                  style="visibility: visible; animation-delay: {{ $delay2 }}s;">
                  <!-- NEW Tag -->
                  <span class="new-tag">NEW</span>

                  <a href="{{ route('sis_home') }}" class="p-2">
                      <div class="funfact-item text-center mb-md-60">
                          <i class="funfact-icon pe-7s-study text-theme-colored1"></i>
                          <h2 class="text-theme-colored1 mt-0 mb-10 fs-5 mt-2">{{SIS_LABEL}}</h2>
                      </div>
                  </a>
              </div>


                        @if(count($links_data) > 0 || count($upload_center_data) > 0)
                @foreach($links_data as $single_link)
                <div class="col-md-6 col-lg-2 col-xl-2 bg-white rounded-3 m-2 funfact-item-container wow fadeInUp" 
                     data-wow-duration="1s" 
                     data-wow-delay="{{ $delay2 }}s" 
                     style="visibility: visible; animation-delay: {{ $delay2 }}s;">
                    <a href="{{ route('page_detail', $single_link->id) }}" class="p-2">
                        <div class="funfact-item text-center mb-md-60">
                            @if($single_link->page_icon && file_exists(public_path('uploads/'.$single_link->page_icon)))
                                <img src="{{ asset('uploads/'.$single_link->page_icon) }}" 
                                     alt="{{ $single_link->page_title }}" 
                                     class="funfact-icon custom-icon"
                                     style="width: 64px; height: 64px; object-fit: contain;">
                            @else
                                <i class="funfact-icon pe-7s-link text-theme-colored1"></i>
                            @endif
                            <h2 class="text-theme-colored1 mt-0 mb-10 fs-5 mt-2">{{$single_link->page_title}}</h2>
                        </div>
                    </a>
                </div>
                @endforeach
            
                @foreach($upload_center_data as $file)
                <div class="col-md-6 col-lg-2 col-xl-2 bg-white rounded-3 m-2 funfact-item-container wow fadeInUp" 
                     data-wow-duration="1s" 
                     data-wow-delay="{{ $delay2 }}s" 
                     style="visibility: visible; animation-delay: {{ $delay2 }}s;">
                    <a href="{{ asset('uploads/' . $file->file_upload) }}" target="_blank" class="p-2">
                        <div class="funfact-item text-center mb-md-60">
                            @if($file->file_icon && file_exists(public_path('uploads/'.$file->file_icon)))
                                <img src="{{ asset('uploads/'.$file->file_icon) }}" 
                                     alt="{{ $file->file_title }}" 
                                     class="funfact-icon custom-icon"
                                     style="width: 64px; height: 64px; object-fit: contain;">
                            @else
                                <i class="funfact-icon pe-7s-link text-theme-colored1"></i>
                            @endif
                            <h2 class="text-theme-colored1 mt-0 mb-10 fs-5 mt-2">{{ $file->file_title }}</h2>
                        </div>
                    </a>
                </div>
                @endforeach
            @else
                <div class="empty-realm">
                    {{-- <p>No magical portals found in this realm.</p> --}}
                </div>
            @endif
            
            <style>
            .funfact-icon.custom-icon {
                width: 64px;
                height: 64px;
                object-fit: contain;
                display: inline-block;
                margin-bottom: 10px;
                transition: transform 0.3s ease;
            }
            
            .funfact-item:hover .funfact-icon.custom-icon {
                transform: scale(1.1);
            }
            
            .funfact-item-container {
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            
            .funfact-item-container:hover {
                transform: translateY(-5px);
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .funfact-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                height: 100%;
                padding: 15px;
            }
            
            .funfact-item h2 {
                text-align: center;
                margin-top: 10px;
                font-size: 1rem;
                line-height: 1.4;
                color: #333;
                transition: color 0.3s ease;
            }
            
            .funfact-item:hover h2 {
                color: #007bff;
            }
            </style>
              
             
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif
  <!-- Section: Upcoming Event -->
  <section>
    <div class="container " dir="{{$current_short_name === "ar" ? "rtl" : "ltr"}}">
      <div class="section-content">
        <div class="row">
          <div class="col-sm-12 col-md-12 col-lg-7 col-xl-7">
            <div class="tm-sc-gallery tm-sc-gallery-grid gallery-style1-current-theme mb-md-40">

              <h4 class="lh-lg" style="text-align:justify" >
                @if ($current_short_name === 'en')
                    {!! $global_setting_data->home_mission_en !!}
                @else
                    {!! $global_setting_data->home_mission !!}
                @endif
            </h4>
              <a href="https://www.youtube.com/watch?v=wH3okmrfQDg" class="col-md-12 col-lg-6 col-xl-6 video-button ">
                <div class="box-hover-effect tm-sc-video-popup tm-sc-video-popup-button-over-image mt-3">
                  <div class="effect-wrapper">
                    
                    <div class="thumb">
                      <img class="w-100" src="{{asset('template_assets/images/home_page/univ.jpeg')}}" alt="" style="height: 55vh;">
                    </div>
                    <div class="animated-css-play-button"><span class="play-icon"><i class="fa fa-play"></i></span></div>
                    
                  </div>
                </div>
              </a>
            </div>
          </div>
         @if(count($events_data) > 0)
    <div class="col-sm-12 col-md-12 col-lg-5 col-xl-5">
        <h2 class="">{{COMING_EVENTS}} </h2>
        <div class="bxslider-current-style2">
            <div class="bxslider bx-nav-top">
                @foreach($events_data as $events_item)
                    <a href="{{ route('news_detail', $events_item->id) }}" class="block-link" style="text-decoration: none; color: inherit;">
                        <div class="border-1px-solid border-left-theme-colored1-3px media p-15 mt-0 mb-15">
                            <div class="testimonial pt-10 text-right">
                                <div class="text-right">
                                    <p class="mb-0 text-right">
                                        {{ Illuminate\Support\Str::limit($events_item->post_title, 70) }}
                                    </p>
                                    <p class="author mt-10 mb-0 text-right">
                                        <span class="text-theme-colored1 text-right">
                                            <i class="fas fa-calendar-alt text-theme-colored1 font-icon sm-display-block"></i> 
                                            {{ $events_item->event_time }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach

            </div>
        </div>
    </div>
@endif
        </div>
      </div>
    </div>
  </section>


  <!-- Section: Ranking -->
  <section class="bg-silver-light" dir="{{$current_short_name === "ar" ? "rtl" : "ltr"}}">
    <div class="container">
      <div class="section-title">
        <div class="row">
          <div class="col-md-8">
            <div class="mb-60">
              <div class="tm-sc tm-sc-section-title section-title">
                <div class="title-wrapper">
                  <h2 class="text-uppercase">{{NUMBERS}} {{$global_web_name}}</h2>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="section-content">
        <div class="row">
          <div class="col-sm-12 col-md-4 col-lg-4 col-xl-4 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" style="visibility: visible; animation-delay: 0.3s; animation-duration: 1s; animation-name: fadeInUp;">
            <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
              <article class="post clearfix mb-sm-30">
                <div class="entry-content p-20">
                  <h3 class="entry-title mt-0 pt-0 h4 fw-700"><a  class="h4 fw-700" >{{INTERNATIONAL_RANK}}</a></h3>
                  <p class="text-left mb-10 mt-15 font-13 "> @if ($current_short_name === 'en')
                    {!!$global_setting_data->ranking_global_en!!}
                  @else
                    {!!$global_setting_data->ranking_global!!}
                  @endif</p>
                </div>
              </article>
            </div>
          </div>

          <div class="col-sm-12 col-md-4 col-lg-4 col-xl-4 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.6s" style="visibility: visible; animation-delay: 0.3s; animation-duration: 1s; animation-name: fadeInUp;">
            <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
              <article class="post clearfix mb-sm-30">
                <div class="entry-content p-20">
                  <h3 class="entry-title mt-0 pt-0 h4 fw-700"><a  class="h4 fw-700" >{{ARAB_RANK}}</a></h3>
                  <p class="text-left mb-10 mt-15 font-13"> @if ($current_short_name === 'en')
                  {!!$global_setting_data->ranking_arabian_en!!}
                @else
                  {!!$global_setting_data->ranking_arabian!!}
                @endif</p>
                </div>
              </article>
            </div>
          </div>

          <div class="col-sm-12 col-md-4 col-lg-4 col-xl-4 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.9s" style="visibility: visible; animation-delay: 0.3s; animation-duration: 1s; animation-name: fadeInUp;">
            <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
              <article class="post clearfix mb-sm-30">
                <div class="entry-content p-20">
                  <h3 class="mt-0 pt-0 h4 fw-700"><a  class="h3 fw-700" >{{LOCAL_RANK}}</a></h3>
                  <p class="text-left mb-10 mt-15 font-13"> @if ($current_short_name === 'en')
                  {!!$global_setting_data->ranking_local_en!!}
                @else
                  {!!$global_setting_data->ranking_local!!}
                @endif</p>
                </div>
              </article>
            </div>
          </div>


        </div>
      </div>
    </div>
  </section>



<!-- Section: Top -->
<section class="layer-overlay overlay-theme-colored2-8 bg-no-repeat bg-pos-center-center" data-tm-bg-img="{{asset('new_assets/images/pattern/p7.png')}}">
  <div class="container">
    <div class="section-title">
      <div class="row">
        <div class="col-md-8">
          <div class="mb-60">
            <div class="tm-sc tm-sc-section-title section-title">
              <div class="title-wrapper">
                <h2 class="text-uppercase line-bottom line-bottom-theme-colored1">{{top_stu}} </h2>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="section-content">
      <div class="row">
        <!-- نور عمار -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s">
          <a href="https://meuc.edu.iq/images/top/نور%20عمار.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/نور%20عمار.png" alt="نور عمار" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">نور عمار عبدالواحد</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- ميس محمد -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.6s">
          <a href="https://meuc.edu.iq/images/top/ميس%20محمد.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/ميس%20محمد.png" alt="ميس محمد" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">ميس محمد</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- ملاك عماد حاتم -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.9s">
          <a href="https://meuc.edu.iq/images/top/ملاك%20عماد%20حاتم.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/ملاك%20عماد%20حاتم.png" alt="ملاك عماد حاتم" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">ملاك عماد حاتم</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- مظهر محمد اسماعيل -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="1.2s">
          <a href="https://meuc.edu.iq/images/top/مظهر%20محمد%20اسماعيل.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/مظهر%20محمد%20اسماعيل.png" alt="مظهر محمد اسماعيل" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">مظهر محمد اسماعيل</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- سجى خميس عباس -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="1.5s">
          <a href="https://meuc.edu.iq/images/top/سجى%20خميس%20عباس.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/سجى%20خميس%20عباس.png" alt="سجى خميس عباس" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">سجى خميس عباس</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- زيد متعب عليوي -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="1.8s">
          <a href="https://meuc.edu.iq/images/top/زيد%20متعب%20عليوي.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/زيد%20متعب%20عليوي.png" alt="زيد متعب عليوي" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">زيد متعب عليوي</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- زهراء عمر حميد -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="2.1s">
          <a href="https://meuc.edu.iq/images/top/زهراء%20عمر%20حميد.jpg" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/زهراء%20عمر%20حميد.jpg" alt="زهراء عمر حميد" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">زهراء عمر حميد</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- دعاء محمود صلبوخ -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="2.4s">
          <a href="https://meuc.edu.iq/images/top/دعاء%20محمود%20صلبوخ.png" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/دعاء%20محمود%20صلبوخ.png" alt="دعاء محمود صلبوخ" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">دعاء محمود صلبوخ</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

        <!-- حفصة قحطان جاسم -->
        <div class="col-sm-12 col-md-4 col-lg-3 col-xl-3 wow fadeInUp" data-wow-duration="1s" data-wow-delay="2.7s">
          <a href="https://meuc.edu.iq/images/top/حفصة%20قحطان%20جاسم.jpg" target="_blank" style="text-decoration: none;">
          <div class="tm-sc tm-sc-blog tm-sc-blog-masonry bg-silver-light blog-style2-current-theme mb-lg-30">
            <article class="post clearfix mb-sm-30">
              <div class="entry-header">
                <div class="post-thumb thumb"> 
                    <img src="https://meuc.edu.iq/images/top/حفصة%20قحطان%20جاسم.jpg" alt="حفصة قحطان جاسم" class="img-responsive w-100"> 
                </div>
                <!--<div class="entry-meta meta-absolute text-center pl-15 pr-15">-->
                <!--  <div class="display-table">-->
                <!--    <div class="display-table-cell">-->
                <!--      <ul>-->
                <!--        <li><span class="text-white"><i class="far fa-calendar mt-4 fs-4"></i> 2024</span></li>-->
                <!--      </ul>-->
                <!--    </div>-->
                <!--  </div>-->
                <!--</div>-->
              </div>
              <div class="entry-content p-20">
                <h4 class="entry-title mt-0 pt-0 fs-5"><span style="color: #333;">حفصة قحطان جاسم</span></h4>
              </div>
            </article>
          </div>
          </a>
        </div>

      </div>
    </div>
  </div>
</section>

  
  <!-- Section: Videos -->
 @if($setting_data->video_status == 'Show' &&   count($video_data) > 0)
    <div class="video-content">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="video-heading">
                        <h2 class="text-white ">{{ VIDEOS }}</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                  <div class="owl-carousel tm-owl-carousel-4col" data-dots="true" data-loop="false" dir="{{$current_short_name === "ar" ? "rtl" : "ltr"}}" >
                    @php
                        $delay = 0.3; // Initial delay in seconds
                    @endphp
                    @foreach($video_data as $item)
                    <div class="item">
                      <div class="video-thumb">
                          <img src="http://img.youtube.com/vi/{{ $item->video_id }}/0.jpg" alt="">
                          <div class="bg"></div>
                          <div class="icon">
                              <a href="http://www.youtube.com/watch?v={{ $item->video_id }}" class="video-button"><i class="fas fa-play"></i></a>
                          </div>
                      </div>
                      <div class="video-caption">
                          <a href="javascript:void;">{{ $item->caption }}</a>
                      </div>
                      <div class="video-date">
                          @php
                          $ts = strtotime($item->created_at);
                          $created_date = date('d F, Y',$ts);
                          @endphp
                          <i class="fas fa-calendar-alt"></i> {{ $created_date }}
                      </div>
                  </div>
                      @php
                        $delay += 0.5; // Increase delay for the next item
                    @endphp
                    @endforeach
                  </div>
                </div>
            </div>
        </div>
    </div>
  @endif


  </div>


@endsection