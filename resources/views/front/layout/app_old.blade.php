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
<html lang="{{$current_short_name}}" dir="{{$current_short_name === "ar" ? "rtl" : "ltr"}}" >
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
		
        <meta name="description" content="">
        <title>{{$global_web_name}}</title>        
		
        <link rel="icon" type="image/png" href="{{ asset('uploads/'.$global_setting_data->favicon) }}">

        @include('front.layout.styles')
        
        @include('front.layout.scripts')

       

        <script type="text/javascript" src="//s7.addthis.com/js/300/addthis_widget.js#pubid=ra-6212352ed76fda0a"></script>        
        
        <!-- Google Analytics -->
        @if($global_setting_data->analytic_status == 'Show')
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $global_setting_data->analytic_id }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $global_setting_data->analytic_id }}');
        </script>
        @endif
        
        <style>
            .website-menu,
            .website-menu .bg-primary,
            .acme-news-ticker-label,
            .search-section button[type="submit"],
            .home-content .left .news-total-item .see-all a,
            .video-content,
            .footer ul.social li a,
            .footer input[type="submit"],
            .scroll-top,
            .widget .poll button,
            .nav-pills .nav-link.active,
            .related-news .owl-nav .owl-prev,
            .related-news .owl-nav .owl-next,
            .bg-website,
            .page-item.active .page-link {
                background: #{{ $global_setting_data->theme_color_1 }}!important;
            }

            .acme-news-ticker,
            .page-item.active .page-link {
                border-color: #{{ $global_setting_data->theme_color_1 }}!important;
            }

            ul.my-news-ticker li a,
            .home-content .left .news-total-item .left-side h3 a:hover,
            .home-content .left .news-total-item .right-side-item .right h2 a:hover,
            .home-content .left .news-total-item .left-side .date-user .user a:hover, 
            .home-content .left .news-total-item .left-side .date-user .date a:hover,
            .home-content .left .news-total-item .right-side-item .right .date-user .user a:hover, 
            .home-content .left .news-total-item .right-side-item .right .date-user .date a:hover,
            .widget .news-item .right h2 a:hover,
            .widget .news-item .right .date-user .user a:hover, 
            .widget .news-item .right .date-user .date a:hover,
            .nav-pills .nav-link,
            .video-carousel .owl-nav .owl-prev,
            .video-carousel .owl-nav .owl-next,
            li.breadcrumb-item a,
            .category-page-post-item h3 a:hover,
            .category-page-post-item .date-user .user a:hover, 
            .category-page-post-item .date-user .date a:hover,
            .related-news .item h3 a:hover,
            .related-news .item .date-user .user a:hover, 
            .related-news .item .date-user .date a:hover,
            .accordion-button:not(.collapsed),
            .login-form a,
            ul.pagination .page-link {
                color: #{{ $global_setting_data->theme_color_1 }}!important;
            }


            .home-main .inner .text-inner .category span, 
            .home-main .inner .text-inner .category span a,
            .home-content .left .news-total-item .left-side .category span, 
            .home-content .left .news-total-item .left-side .category span a,
            .home-content .left .news-total-item .right-side-item .right .category span, 
            .home-content .left .news-total-item .right-side-item .right .category span a,
            .widget .news-item .right .category span, 
            .widget .news-item .right .category span a,
            .category-page-post-item .category span, 
            .category-page-post-item .category span a,
            .tag-section-content span {
                background: #{{ $global_setting_data->theme_color_2 }}!important;
            }

            .nav-pills .nav-link.active,
            .page-item.active .page-link {
                color: #fff!important;
            }

            .related-news .item .category span{
                background: #{{ $global_setting_data->theme_color_2 }}!important;
            }


element.style {
}
.top ul {
    margin-bottom: 0;
    padding-right: 0;
}
.justify-content-end {
    justify-content: flex-end!important;
}
.flex-row {
    flex-direction: row!important;
}
.d-flex {
    display: flex!important;
}
dl, ol, ul {
    margin-top: 0;
    margin-bottom: 1rem;
}
ol, ul {
    padding-left: 0px !important;
}
          .dropdown-menu {
    min-width: fit-content !important;
}

        .translated-ltr{
            margin-top: -40px;
        }
        .translated-rtl{
            margin-top: -40px;
        }
        .goog-te-banner-frame{
            display: none;
            margin-top: -20px;
        }
        .goog-logo-link{
            display: none !important;
        }
        .goog-te-gadget{
            color: transparent !important;
        }
        #goog-gt-tt{
            display:none !important;
        }
        
        .VIpgJd-ZVi9od-ORHb-OEVmcd, .VIpgJd-ZVi9od-l4eHX-hSRGPd img {
            display:none !important;
        }

        
        .VIpgJd-ZVi9od-l4eHX-hSRGPd, .VIpgJd-ZVi9od-l4eHX-hSRGPd:link, .VIpgJd-ZVi9od-l4eHX-hSRGPd:visited, .VIpgJd-ZVi9od-l4eHX-hSRGPd:hover, .VIpgJd-ZVi9od-l4eHX-hSRGPd:active{
            display: none !important;
        }

        #google_translate_element .goog-te-combo {
          display: none;
        }
        
          #flag-ar { display: none; } 
          
          .clickable-flag:hover {
            cursor: pointer;
          }

          .navbar-light .navbar-nav .nav-link {
            font-size: 13px !important;
          }
        </style>
    <link href="{{asset('css/app.css')}}" rel="stylesheet">
    </head>

    @php
    $current_lang_id = \App\Models\Language::where('short_name',$current_short_name)->first()->id;

    $page_data = \App\Models\Page::where('language_id',$current_lang_id)->first();
    @endphp
    <body>
        
        @if($global_setting_data->top_bar_status == 'Show')
        <div class="website-menu d-none d-md-block" style="">
            <div class="container" style="">
                <div class="row">
                    <div class="col-md-12 ">
                        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
                            
                            
                                <div class="col-6">
        
                                    <ul class="navbar-nav mb-2 mb-lg-0 p-0 ">
                                        <li class="nav-item">
                                            <li class="contact-phone nav-link ">
                                                <i class="fa fa-phone font-icon sm-display-block"></i> Tel: {{$global_setting_data->top_bar_tel}}
                                            </li>
                                        </li>
                                        
                                        @if ($global_setting_data->top_bar_email_status == 'Show')
                                            <li class="nav-item">
                                                <li class="contact-email nav-link">
                                                    <i class="fa fa-envelope font-icon sm-display-block"></i> {{$global_setting_data->top_bar_email}}
                                                </li>
                                            </li>
                                        @endif
                                        
                                            
                                    </ul>
        
                                </div>
                               
        
                                <div class="col-6">
                                    <div class=" d-flex justify-content-end">
                                        @if ($global_setting_data->top_bar_social_media_status == 'Show')
                                        <ul class="navbar-nav mb-2 mb-lg-0 p-0">
                                            <li class="nav-item">
                
                                                
                                                    <li><a target="_blank" class="nav-link" href="https://facebook.com/{{$global_setting_data->top_bar_facebook}}"><i class="fab fa-facebook"></i></a></li>
                                                    <li><a target="_blank" class="nav-link" href="https://www.instagram.com/{{$global_setting_data->top_bar_instagram}}"><i class="fab fa-instagram"></i></a></li>
                                                    <li><a target="_blank" class="nav-link" href="https://www.youtube.com/{{$global_setting_data->top_bar_youtube}}"><i class="fab fa-youtube"></i></a></li>
                                                  </ul>
                
                                            </li>
                                        </ul>
                                        @endif
                                        
                                    </div>
                                    
                                
                           
                        </nav>
                    </div>
                </div>
            </div>
        </div>
        @endif
       


        <div class="heading-area" style="box-shadow: 0px 5px 11px -2px rgba(0,0,0,0.1);
        -webkit-box-shadow: 0px 5px 11px -2px rgba(0,0,0,0.1);
        -moz-box-shadow: 0px 5px 11px -2px rgba(0,0,0,0.1);">
            
            <div class="container">
                <div class="row nav_row">
                    
                    <div class="col-2  d-block d-md-none  ">

                        @include('front.layout.nav')

                    </div>
                    
                    <style>
                        @media (max-width: 767px) {
                            .flex-row.align-items-center {
                                margin-right: 0 !important;
                            }
                        }
                    </style>

                  <div class="col-12 col-sm-10 col-md-2 d-flex align-items-center" style="display: flex !important;">
                    <div class="logo" style="display: flex !important;">
                        <a href="{{ route('home') }}">
                            <div class="d-flex flex-row align-items-center" style="margin-right:-40px; display: flex !important;">
                                <img src="{{ asset('uploads/'.$global_setting_data->logo) }}" alt="" style="display: block !important;">
                                <h4 style=" font-size:1rem !important; margin-right:8px; margin-left:8px; color: #{{ $global_setting_data->theme_color_1 }};" class="h4 logo_title fw-bold">{{ $global_web_name }}</h4>
                            </div>
                        </a>
                    </div>
                </div>

                    <!--<div class="col-md-9 d-md-flex align-items-center d-none d-md-block">-->
                <div class="col-md-10 d-flex align-items-center " >
                    <div class="d-none d-md-block" >
                        @include('front.layout.nav')
                    </div>
                       <div id="customLanguageSelector" style="margin-right:auto;">
                  <!--<img id="flag-en" class="clickable-flag" src="https://www.countryflags.com/wp-content/uploads/united-states-of-america-flag-png-large.png" style="height:18px;" alt="English" onclick="changeLanguage('en')">-->
                  {{-- <span id="flag-en" class="clickable-flag" onclick="changeLanguage('en')" style="border-style: ridge; border-radius: 10%;">English</span>
                  <span id="flag-ar" class="clickable-flag" onclick="changeLanguage('ar')" style="border-style: ridge; border-radius: 10%;">العربية</span> --}}
                  <!--<img id="flag-ar" class="clickable-flag" src="https://www.countryflags.com/wp-content/uploads/iraq-flag-png-large.png" style="height:20px;" alt="Arabic" onclick="changeLanguage('ar')">-->
                </div>

                <div id="google_translate_element"></div>
                
                <script type="text/javascript">
                function googleTranslateElementInit() {
                  new google.translate.TranslateElement({pageLanguage: 'ar', includedLanguages: 'en,ar'}, 'google_translate_element');
                }
                </script>
                
                <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
                
               <script>
                  document.addEventListener('DOMContentLoaded', function() {
                   
                  });
                  
                  function resetPage(forceReloadFromServer) {
                        location.reload(forceReloadFromServer);
                    }
                
                  function changeLanguage(language) {
                    var selectField = document.querySelector("#google_translate_element select");
                    for (var i = 0; i < selectField.children.length; i++) {
                      var option = selectField.children[i];
                      if (option.value == language) {
                        selectField.selectedIndex = i;
                        selectField.dispatchEvent(new Event('change'));
                        break;
                      }
                    }
                
                    if(language == 'en') {
                      document.getElementById('flag-ar').style.display = 'inline'; 
                      document.getElementById('flag-en').style.display = 'none';
                      document.body.setAttribute('dir', 'ltr'); 
                    }
                    else if (language == 'ar') {
                      document.getElementById('flag-en').style.display = 'inline'; 
                      document.getElementById('flag-ar').style.display = 'none';
                      document.body.setAttribute('dir', 'rtl');
                      resetPage(true);
                    }
                    
                    var swiperContainer = document.querySelector('.swiper-container');
                      if (swiperContainer) {
                        swiperContainer.style.direction = 'rtl'; 
                      }
                    
                  }
                </script>




                    </div>
                </div>
            </div>
          
                                </div>
        </div>
        
        

        @yield('main_content')


        <div class="footer">
            <div class="container">
                <div class="row">
                    <div class="col-md-3">
                        <div class="item">
              <!--              <h2 class="heading">{{ FOOTER_COL_1_HEADING }}</h2>-->
              <!--              <p>-->
                                
              <!--كلية الشرق الاوسط الجامعة وهي كلية عراقية أهلية تأسست في 23/4/1990 بطلب من نقابة المعلمين/المركز العام في العراق. حيث تم افتتاح الجامعة على اساس الاقسام كلية التربية فقط حيث كانت تضم اقسام التاريخ والجغرافية وكان أول عام دراسي كان في موسم 1990-1991. وفي عام 1993 تم إضافة قسم علوم الحاسوب وبعد عام 2004 تم إضافة قسم القانون وقسم الترجمة وقسم أدارة الأعمال وفي عام 2005 تم إضافة اقسام الهندسة التقنية الحاسوب والقدرة الكهربائية والاتصالات وبعد عامين تم إضافة قسم علوم الحياة «تحليلات مرضية» كأول قسم طبي في الكلية. في عام 2015 تم افتتاح قسم الصيدلة فيها. تعتبر كلية الشرق الاوسط من اقدم الكليات الاهلية في العراق.-->

              <!--              </p>-->
                        
                         <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1997.0647090978327!2d44.33819336292369!3d33.338171141404565!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x15577e94447c1e33%3A0xf896acfb1291c603!2sAl%20Mamoun%20University%20College!5e0!3m2!1sen!2siq!4v1710558524647!5m2!1sen!2siq" width="400" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="item">
                            <h2 class="heading">{{ FOOTER_COL_2_HEADING }}</h2>
                            <ul class="useful-links">
                                <li><a href="{{ route('home') }}">{{ HOME }}</a></li>

                                @if($page_data->terms_status == 'Show')
                                <li><a href="{{ route('terms') }}">{{ $page_data->terms_title }}</a></li>
                                @endif
                                
                                 @if($page_data->faq_status == 'Show')
                                <li>
                                    <a  {{ Request::is('faq') ? 'active' : ''}}" aria-current="page" href="{{ route('faq') }}" style="font-size:small;">{{ $page_data->faq_title }}</a>
                                </li>
                                @endif

                                @if($page_data->privacy_status == 'Show')
                                <li><a href="{{ route('privacy') }}">{{ $page_data->privacy_title }}</a></li>
                                @endif
                                
                                {{-- @if($page_data->disclaimer_status == 'Show')
                                <li><a href="{{ route('disclaimer') }}">{{ $page_data->disclaimer_title }}</a></li>
                                @endif --}}
                                
                                <li><a href="https://almamonuc.edu.iq/news-detail/317">{{org_str}}</a></li>

                                @if($page_data->contact_status == 'Show')
                                <li><a href="{{ route('contact') }}">{{ $page_data->contact_title }}</a></li>
                                @endif
                                <li><a href="https://almamonuc.edu.iq/news-detail/216">{{dept_email}}</a></li>
                                <li><a href="https://almamonuc.edu.iq/news-detail/218">{{related_site}}</a></li>

                            </ul>
                        </div>
                    </div>
                    
                    
                    <div class="col-md-3">
                        <div class="item">
                            <h2 class="heading">{{ FOOTER_COL_3_HEADING }}</h2>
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
                                    {{$global_setting_data->top_bar_email}}
                                </div>
                            </div>
                            <div class="list-item">
                                <div class="left">
                                    <i class="fas fa-phone-alt"></i>
                                </div>
                                <div class="right">
                                    {{$global_setting_data->top_bar_tel}}
                                </div>
                            </div>
                            <ul class="social">
                                @foreach($global_social_item_data as $item)
                                <li><a href="{{ $item->url }}" target="_blank"><i class="{{ $item->icon }}"></i></a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="item">
                            <h2 class="heading">{{ FOOTER_COL_4_HEADING }}</h2>
                            <p>
                                {{ NEWSLETTER_TEXT }} 
                            </p>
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
        </div>

        <!--<div class="copyright">-->
        <!--    {{ $global_web_name }} © 2023-->
        <!--</div>-->
        
        <div class="copyright">
            {{ $global_web_name }} © <span id="current-year"></span>
        </div>
        <script>
            document.getElementById('current-year').textContent = new Date().getFullYear();
        </script>

     
        <div class="scroll-top">
            <i class="fas fa-angle-up"></i>
        </div>
		
        @include('front.layout.scripts_footer')


        <script>
            (function($){
                $(".form_subscribe_ajax").on('submit', function(e){
                    e.preventDefault();
                    $('#loader').show();
                    var form = this;
                    $.ajax({
                        url:$(form).attr('action'),
                        method:$(form).attr('method'),
                        data:new FormData(form),
                        processData:false,
                        dataType:'json',
                        contentType:false,
                        beforeSend:function(){
                            $(form).find('span.error-text').text('');
                        },
                        success:function(data)
                        {
                            $('#loader').hide();
                            if(data.code == 0)
                            {
                                $.each(data.error_message, function(prefix, val) {
                                    $(form).find('span.'+prefix+'_error').text(val[0]);
                                });
                            }
                            else if(data.code == 1)
                            {
                                $(form)[0].reset();
                                iziToast.success({
                                    title: '',
                                    position: 'topRight',
                                    message: data.success_message,
                                });
                            }
                            
                        }
                    });
                });
            })(jQuery);
        </script>
        <div id="loader"></div>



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
		
         <!--Start of Tawk.to Script-->
      {{-- <script type="text/javascript">
        var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
        (function(){
        var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
        s1.async=true;
        s1.src='https://embed.tawk.to/64a2abea94cf5d49dc613862/1h4dmv374';
        s1.charset='UTF-8';
        s1.setAttribute('crossorigin','*');
        s0.parentNode.insertBefore(s1,s0);
        })();
        </script> --}}
        <!--End of Tawk.to Script-->
        
   </body>
</html>