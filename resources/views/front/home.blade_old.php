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
    * :not(i){
        font-family: "IBM Plex Sans Arabic", sans-serif !important;
    }
    .nav-pills .nav-link.active {
        padding: 6px;
        padding-right: 10px;
        padding-left: 10px;
    }

    .share {
        background: #fafafa;
        height: 50px;
        border-radius: 40px;
        cursor: pointer;
        position: relative;
        overflow: hidden;
        justify-content: center;
        align-items: center;
        display: flex;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        border: none;
        width: 100%; /* Make width responsive */
    }

    
    /* Scale effect on hover (disabled)
    .share:hover {
        transform: scale(1.1);
    }
    */
    
       .share-link {
        position: absolute;
        background: #002651;
        width: 100%;
        height: 100%;
        justify-content: center;
        align-items: center;
        display: flex;
        color: #fff;
        font-size: 20px; 
        font-weight: bold;
        transition: 0.3s linear;
        z-index: 999;
        border-radius: 40px;
        text-decoration: none;
        text-align:center;
    }
    
    @media (max-width: 768px) {
    .share-link {
        font-size: 16px; 
    }
    

        }
        
        /* Icon and text spacing */
    .fa-file-alt, .fa-file-text-o, .fa-money {
            margin-right: 10px;
        }
         .icon-single-container {
          margin-bottom: 10px; 
        }

    
    /* Optional: additional styling for the icon and text spacing */
    .fa-file-alt {
        margin-right: 10px;
    }

        /*.share span .fa-share-alt{*/
        /*  margin-right: 5px;*/
        /*  font-size: 16px;*/
        /*}*/
        /*.share:hover span{*/
        /* transform: translateX(-100%);*/
        /*}*/
        /*.share a{*/
        /*  margin: 5px;*/
        /*}*/
        /*.share a:hover{*/
        /*  transform: translateY(-10%);*/
        /*}*/
        /*.share a .fa-facebook{*/
        /*  color:  #3b5998;*/
        /*}*/
        /*.share a .fa-pinterest{*/
        /*  color:  #E60023;*/
        /*}*/
        /*.share a .fa-whatsapp{*/
        /*  color:  #075e54;*/
        /*}*/
        /*.share a .fa-twitter{*/
        /*  color:   #00acee;*/
        /*}*/

        
</style>



    @if ($current_short_name === 'en')
    <style>
    .line-bottom:after {
        left: 0 !important;
    }
    </style>
    @else
    <style>
    .line-bottom:after {
        right: 0 !important;
    }
    </style>
    @endif

{{-- <div class="slider-content bg-white mt-0">
    <img class="img-fluid"  style=" filter: brightness(50%); min-width:100vw" src="{{ asset('uploads/slider_images/1.jpg') }}" alt="">
    
    <div class="row ">
        <div class="rellax col-8 position-absolute slider_row_content" style="{{$current_short_name == "en" ? 'left' : 'right'}}:4rem" >
            <h2 class="h2 fw-bold slider_title text-white">{{$global_web_name}} </h2>
            <div class="col-5">
                <hr style="  border: 1px solid #{{$global_setting_data->theme_color_1}}; opacity:1" >
            </div>
           
            <h5 class="h5 fw-light text-white citizen_title">{{IRAQI_CITIZENS}}</h5>
            <a href="{{route('terms')}}" type="button" class="btn btn-outline-light custom_outline" style="margin-top:5%" >{{SLIDER_BUTTON_TEXT}}</a>
        </div>

        
    </div>
    

</div> --}}

@if($setting_data->news_ticker_status == "Show" )
    <div class="swiper-container" id="swiper-container" dir="rtl" >
        
        <!-- swiper slides -->
        <div class="swiper-wrapper">

            @php $i=0; @endphp
            @foreach($slider_post_data as $item)
                @php $i++; @endphp                                
                @if($i>$setting_data->news_ticker_total)
                    @break
                @endif
                <a href="{{ route('news_detail',$item->id) }}" class="swiper-slide" style="background-image: url('{{ asset('uploads/'.$item->post_photo) }}');">
                <h2>{{$item->post_title}}</h2>
            </a>
            @endforeach
           

            
            
        
        </div>
        <!-- !swiper slides -->
        
        <!-- next / prev arrows -->
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
        <!-- !next / prev arrows -->
        
        <!-- pagination dots -->
        <div class="swiper-pagination"></div>
        <!-- !pagination dots -->
    </div>
@endif










   <!-- Section: About -->
   <section class="">
    <div class="container pt-5 pb-5">
      <div class="section-content">
        <div class="row">
          <div class="col-md-12 col-lg-6 col-xl-6">
            <h2 class=" h4 fw-bold text-uppercase mt-0 line-bottom line-bottom-theme-colored1"> {{ABOUT_UNIV}} {{$global_web_name}}</h2>
            <h4 class="lh-lg" style="text-align:justify" >
                @if ($current_short_name === 'en')
                    {!! $global_setting_data->home_mission_en !!}
                @else
                    {!! $global_setting_data->home_mission !!}
                @endif
            </h4>
          
          </div>
         
          <a href="https://www.youtube.com/watch?v=wH3okmrfQDg" class="col-md-12 col-lg-6 col-xl-6 video-button">
            <div class="box-hover-effect tm-sc-video-popup tm-sc-video-popup-button-over-image">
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
    </div>
  </section>

  <!-- Section: Funfacts -->
  <section class="layer-overlay overlay-theme-colored2-9 bg-no-repeat bg-pos-center-center" data-tm-bg-img="{{asset('template_assets/images/bg/bg2.jpg')}} ">
    <div class="container pt-100 pb-100">
      <div class="section-content">
        <div class="container">
          <div class="row">

            <div class="col-md-6 col-lg-3 col-xl-3">
              <div class="funfact-item text-center mb-md-60">
                <i class="funfact-icon pe-7s-user text-theme-colored1"></i>
                <h2 data-animation-duration="2000" data-value="{{$global_setting_data->ranking_student_no}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                <p class="text-white title mb-0 fw-bold"> {{STU_COUNT}}</p>
              </div>
            </div>
            
            <div class="col-md-6 col-lg-3 col-xl-3">
              <div class="funfact-item text-center mb-md-60">
                <i class="funfact-icon pe-7s-users text-theme-colored1"></i>
                <h2 data-animation-duration="2000" data-value="{{$global_setting_data->ranking_teachers_no}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                <p class="text-white title mb-0 fw-bold">{{LECTURER_COUNT}}</p>
              </div>
            </div>
            <div class="col-md-6 col-lg-3 col-xl-3">
              <div class="funfact-item text-center mb-sm-60">
                <i class="funfact-icon pe-7s-culture text-theme-colored1"></i>
                <h2 data-animation-duration="2000" data-value="{{$global_setting_data->ranking_sections_no}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                <p class="text-white title mb-0 fw-bold">{{SECTION_COUNT}}</p>
              </div>
            </div>
            <div class="col-md-6 col-lg-3 col-xl-3">
              <div class="funfact-item text-center">
                <i class="funfact-icon pe-7s-bookmarks text-theme-colored1"></i>
                <h2 data-animation-duration="2000" data-value="{{$global_setting_data->ranking_labs_no}}" class="text-white counter animate-number mt-0 mb-10">0</h2>
                <p class="text-white title mb-0 fw-bold">{{LAB_COUNT}}</p>
              </div>
            </div>
            <h4 style="text-align:left; color:aliceblue; font-weight:900; margin-top:20px;">
                <a style="font-size:1.40rem;" href="{{route('activity')}}" >{{MORE_ABOUT}} {{$global_web_name}} >></a>
            </h4>
          </div>
        </div>
      </div>
    </div>
  </section>





<div class="search-section">
    <div class="container">
        <h2 class="h4 fw-bold pt-3" >{{SEARCH_TITLE}}</h2>
        <div class="inner">
            <form action="{{ route('search_result') }}" method="post">
                @csrf
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <input type="text" name="text_item" class="form-control input-md" placeholder="{{ TITLE_DESCRIPTION }}">
                        </div>
                    </div>

                    
                    
                    <div class="col-md-3">
                        <div class="form-group">
                            <select name="sub_category" id="sub_category" class="form-select">
                                <option value="">{{SEARCH_CAT}}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <input type="hidden" name="category" id="category" class="form-select" />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">{{ SEARCH }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="home-content bg-silver-light pt-4">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-md-12 left-col">
                <div class="left">

                    @foreach($sub_category_data as $item)

                        @if(count($item->rPost)==0)
                            @continue
                        @endif

                        <!-- News Of Category -->
                        <div class="news-total-item ">
                            <div class="row d-flex align-items-center">
                                <div class="col-lg-6 col-md-12 ">
                                    <h2 class="h4 fw-bold" >{{ $item->sub_category_name }}</h2>
                                </div>
                                <div class="col-lg-6 col-md-12 see-all">
                                    <a href="{{ route('category',$item->id) }}" class="btn btn-primary btn-sm">{{ SEE_ALL_NEWS }}</a>
                                </div>
                                <div class="col-md-12">
                                    <div class="bar"></div>
                                </div>
                            </div>
                            <div class="row">
                                @foreach($item->rPost as $single)
                                    @if($loop->iteration == 2)
                                        @break
                                    @endif
                                    <a href="{{ route('news_detail',$single->id) }}" >
                                        <div class="col-lg-4 col-md-12">
                                            <div class="left-side">
                                                <div class="photo">
                                                    <img src="{{ asset('uploads/'.$single->post_photo) }}" alt="">
                                                </div>
                                                <div class="category">
                                                    <span class="badge bg-success">{{ $item->sub_category_name }}</span>
                                                </div>
                                                <h3><a href="{{ route('news_detail',$single->id) }}">{{ $single->post_title }}</a></h3>
                                                <div class="date-user">
                                                    <div class="date">
                                                        @php
                                                        $ts = strtotime($single->created_at);
                                                        $updated_date = date('d F, Y',$ts);
                                                        @endphp
                                                        <a href="javascript:void;">{{ $updated_date }}</a>
                                                    </div>
                                                </div>
                                                <div class="post-short-text">
                                                    {!! strip_tags($single->post_detail) !!}
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                    
                                @endforeach
                                
                                <div class="col-lg-6 col-md-12">
                                    <div class="right-side">

                                        @foreach($item->rPost as $single)
                                            @if($loop->iteration == 1)
                                                @continue
                                            @endif
                                            @if($loop->iteration == 6)
                                                @break
                                            @endif
                                            <div class="right-side-item">
                                                <div class="left">
                                                    <img src="{{ asset('uploads/'.$single->post_photo) }}" alt="">
                                                </div>
                                                <div class="right">
                                                    <div class="category">
                                                        <span class="badge bg-success">{{ $item->sub_category_name }}</span>
                                                    </div>
                                                    <h2><a href="{{ route('news_detail',$single->id) }}">{{ $single->post_title }}</a></h2>
                                                    <div class="date-user">
                                                        {{-- <div class="user">
                                                            @if($single->author_id==0)
                                                                @php
                                                                $user_data = \App\Models\Admin::where('id',$single->admin_id)->first();
                                                                @endphp
                                                            @else
                                                                @php
                                                                $user_data = \App\Models\Author::where('id',$single->author_id)->first();
                                                                @endphp
                                                            @endif
                                                            <a href="javascript:void;">{{ $user_data->name }}</a>
                                                        </div> --}}
                                                        <div class="date">
                                                            @php
                                                            $ts = strtotime($single->created_at);
                                                            $updated_date = date('d F, Y',$ts);
                                                            @endphp
                                                            <a href="javascript:void;">{{ $updated_date }}</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- // News Of Category -->


                    @endforeach




                </div>
            </div>
            {{-- <div class="col-lg-4 col-md-6 sidebar-col">
                @include('front.layout.sidebar')
            </div> --}}
        </div>
    </div>
</div>

<section>
    <div class="container" style="padding-top: unset; padding-bottom: unset;">
        <div class="section-content">
            <div class="row">
                <div class="col-sm-12 col-md-12 col-lg-12">
                    <iframe src="https://elearn.almamonuc.edu.iq/teachslider" style="width:100%; height:750px; border:none; padding-bottom: 50px;"></iframe>
                </div>
            </div>
            <div style="text-align: end; margin-top: -112px;">
              <a href="https://elearn.almamonuc.edu.iq/" style=" background-color:#1F3A93; color:#fff!important;">>>>{{LIST_ALL_TEACHERS}}<<<</a>
            </div>
            
        </div>
    </div>
</section>

<!-- Section: Upcoming Event -->
<section>
    <div class="container" style="padding-top: unset!important; >
      <div class="section-content">
        <div class="row">

          <div class="col-sm-12 col-md-12 col-lg-6">
            <h2 class="line-bottom line-bottom-theme-colored1 h4 fw-bold">{{WHY_TITLE}} <span class="h4 fw-bold">{{$global_web_name}} </span></h2>
              @if ($current_short_name === 'en')
                     {!!$global_setting_data->ranking_overview_text_en!!}
                @else
                    {!!$global_setting_data->ranking_overview_text!!}
                @endif
            <div class="accordion tm-accordion accordion-classic accordion-theme-colored1" id="accordion500">
              <div class="accordion-item">
                <h2 class="accordion-header" id="heading501">
                  <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse501" aria-expanded="false" aria-controls="collapse501">
                    <strong>{{INTERNATIONAL_RANK}}</strong>
                  </button>
                </h2>
                <div id="collapse501" class="accordion-collapse collapse " aria-labelledby="heading501" data-bs-parent="#accordion500">
                  <div class="accordion-body">
                  @if ($current_short_name === 'en')
                  {!!$global_setting_data->ranking_global_en!!}
                @else
                  {!!$global_setting_data->ranking_global!!}
                @endif
                  </div>
                </div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header" id="heading502">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse502" aria-expanded="false" aria-controls="collapse502">
                    <strong>{{ARAB_RANK}}</strong>
                  </button>
                </h2>
                <div id="collapse502" class="accordion-collapse collapse" aria-labelledby="heading502" data-bs-parent="#accordion500">
                  <div class="accordion-body">
                @if ($current_short_name === 'en')
                  {!!$global_setting_data->ranking_arabian_en!!}
                @else
                    {!!$global_setting_data->ranking_arabian!!}
                @endif
                  </div>
                </div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header" id="heading503">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse503" aria-expanded="false" aria-controls="collapse503">
                    
                    <strong>{{LOCAL_RANK}}</strong>
                </h2>
                <div id="collapse503" class="accordion-collapse collapse" aria-labelledby="heading503" data-bs-parent="#accordion500">
                  <div class="accordion-body">
                   @if ($current_short_name === 'en')
                  {!!$global_setting_data->ranking_local_en!!}
                @else
                   {!!$global_setting_data->ranking_local!!}
                @endif
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-sm-12 col-md-12 col-lg-6">
            <h2 class="line-bottom line-bottom-theme-colored1 h4 fw-bold">{{COMING_EVENTS}}</h2>
            
            @foreach ( $events_data as $events_item )
            <div class="upcoming-events-current-style mb-10 mb-sm-40">
              <div class="row align-items-center">
                <div class="col-sm-3 pr-0 pr-sm-15">
                  <div class="thumb">
                    <img class="w-100" src="{{ asset('uploads/'.$events_item->post_photo) }}" alt="...">
                  </div>
                </div>
                <div class="col-sm-8">
                  <div class="event-details p-15 pt-0 pb-0">
                    <h5 class="media-heading text-uppercase mt-0 mb-0 mt-sm-15">{{ Illuminate\Support\Str::limit($events_item->post_title, 70) }}  </h5>
                    <ul class="event-location mb-10">
                      {{-- <li class="event-time"><i class="far fa-clock text-theme-colored2 font-icon sm-display-block"></i> 04:00 </li> --}}
                      <li class="event-address"><i class="fas fa-calendar-alt text-theme-colored2 font-icon sm-display-block"></i> {{$events_item->event_time}}</li>
                    </ul>
                    {{-- <p class="mb-10">حفل التخرج المركزي</p> --}}
                    <a class="text-theme-colored2" href="{{ route('news_detail',$events_item->id) }}">التفاصيل →</a>
                  </div>
                </div>
                <div class="col"></div>
              </div>
            </div>
            @endforeach

            

            
       
            
          </div>
          
        </div>
      </div>
    </div>
  </section>



<section class="enchanted-links-realm">
    <div class="mystical-container" >
        <div class="realm-content">
            <div class="scroll-of-wonders">
                @if(count($links_data) > 0 || count($upload_center_data) > 0)
                    @foreach($links_data as $single_link)
                        <div class="magic-portal col-lg-4 col-md-6 col-sm-12">
                            <div class="shimmering-orb">
                                <a class="portal-gateway" href="{{ route('page_detail', $single_link->id) }}">
                                    <i class="fa-solid fa-link portal-icon"></i>
                                    <span class="portal-text">{{$single_link->page_title}}</span>
                                    <div class="portal-glow"></div>
                                </a>
                            </div>
                        </div>
                    @endforeach

                    @foreach($upload_center_data as $file)
                        <div class="magic-portal col-lg-4 col-md-6 col-sm-12">
                            <div class="shimmering-orb">
                                <a class="portal-gateway" href="{{ asset('uploads/' . $file->file_upload) }}" target="_blank">
                                    <i class="fa-solid fa-file portal-icon"></i>
                                    <span class="portal-text">{{ $file->file_title }}</span>
                                    <div class="portal-glow"></div>
                                </a>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="empty-realm">
                        <p>No magical portals found in this realm.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<style>
.enchanted-links-realm {
    background: linear-gradient(135deg, #1a1a2e, #16213e);
    padding: 4rem 0;
    color: #fff;
}

.mystical-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 15px;
}

.scroll-of-wonders {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-start;
    gap: 2rem;
}

.magic-portal {
    perspective: 1000px;
    transition: transform 0.3s ease;
    width: calc(33.333% - 2rem);
    margin-bottom: 2rem;
}

.magic-portal:hover {
    transform: scale(1.05);
}

.shimmering-orb {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    height: 100%;
}

.shimmering-orb:hover {
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
}

.portal-gateway {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    text-decoration: none;
    color: #fff;
    position: relative;
    overflow: hidden;
    z-index: 1;
    height: 100%;
}

.portal-icon {
    font-size: 1.5rem;
    margin-right: 1rem;
    color: #00ffcc;
}

.portal-text {
    position: relative;
    z-index: 2;
    font-size: 1rem;
    font-weight: 600;
    transition: color 0.3s ease;
    flex: 1;
}

.portal-glow {
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, rgba(255,255,255,0) 70%);
    transform: scale(0);
    transition: transform 0.6s ease-out;
}

.portal-gateway:hover .portal-glow {
    transform: scale(1);
}

.portal-gateway:hover .portal-text {
    color: #f0f0f0;
}

.empty-realm {
    text-align: center;
    padding: 3rem;
    font-style: italic;
    color: #a0a0a0;
}

@media (max-width: 992px) {
    .magic-portal {
        width: calc(50% - 2rem);
    }
}

@media (max-width: 768px) {
    .magic-portal {
        width: 100%;
    }
}
</style>




@if($setting_data->video_status == 'Show')
<div class="video-content">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="video-heading">
                    <h2>{{ VIDEOS }}</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="video-carousel owl-carousel">
                    @foreach($video_data as $item)

                    @if($loop->iteration > $setting_data->video_total)
                        @break
                    @endif
                    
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
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if(!empty($home_ad_data) && $home_ad_data->above_footer_ad_status == 'Show')
{{-- <div class="ad-section-3">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                @if($home_ad_data->above_footer_ad_url == '')
                    <img src="{{ asset('uploads/'.$home_ad_data->above_footer_ad) }}" alt="">
                @else
                    <a href="{{ $home_ad_data->above_footer_ad_url }}"><img src="{{ asset('uploads/'.$home_ad_data->above_footer_ad) }}" alt=""></a>
                @endif
            </div>
        </div>
    </div>
</div> --}}
@endif



<script>
    (function($){
        $(document).ready(function(){
            var categoryId = 16;
                if(categoryId) {
                    $.ajax({
                        type: "get",
                        url: "{{ url('/subcategory-by-category/') }}" + "/" + categoryId,
                        success: function(response) {
                            $("#sub_category").html(response.sub_category_data);
                        },
                        error:function(err){

                        }
                    })
                }
            // $("#category").on("change", function(){
            //     var categoryId = $("#category").val();
            //     if(categoryId) {
            //         $.ajax({
            //             type: "get",
            //             url: "{{ url('/subcategory-by-category/') }}" + "/" + categoryId,
            //             success: function(response) {
            //                 $("#sub_category").html(response.sub_category_data);
            //             },
            //             error:function(err){

            //             }
            //         })
            //     }
            // })
        });
    })(jQuery);
</script>

<!--<script src="https://cdn.jsdelivr.net/gh/dixonandmoe/rellax@master/rellax.min.js"></script>-->
<!--<script>-->
<!--  var rellax = new Rellax('.rellax', {-->
<!--    speed: -1,-->
<!--    center: true,-->
<!--    wrapper: null,-->
<!--    round: true,-->
<!--    vertical: true,-->
<!--    horizontal: false-->
<!--  });-->
<!--</script>-->



@endsection