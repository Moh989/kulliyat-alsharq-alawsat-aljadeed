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
    function hexToRgb($hex, $opacity)
    {
        // Remove the hash symbol (#) if it exists
        $hex = str_replace('#', '', $hex);

        // If shorthand hex (e.g., #FFF), expand it to full form (e.g., #FFFFFF)
        if (strlen($hex) == 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        // Convert the hex values to RGB
        $r = hexdec(substr($hex, 0, 2)); // Red
        $g = hexdec(substr($hex, 2, 2)); // Green
        $b = hexdec(substr($hex, 4, 2)); // Blue

        return "rgba($r, $g, $b, $opacity)";
    }

@endphp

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
        background: #{{ $global_setting_data->theme_color_1 }} !important;
    }

    .acme-news-ticker,
    .page-item.active .page-link {
        border-color: #{{ $global_setting_data->theme_color_1 }} !important;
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
        color: #{{ $global_setting_data->theme_color_1 }} !important;
    }

    .main-nav .nav-link .active {
        background-color: red !important
    }

    .dropdown-item {
        text-align: right !important;
    }

    .dropdown-menu[data-bs-popper] {
        right: 0 !important;
    }

    /* New CSS for active link */
    .nav-link.active {
        font-weight: bolder;
        color: #{{ $global_setting_data->theme_color_1 }}
        /* Make text bold */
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
        background: #{{ $global_setting_data->theme_color_2 }} !important;
    }

    .nav-pills .nav-link.active,
    .page-item.active .page-link {
        color: #fff !important;
    }

    .related-news .item .category span {
        background: #{{ $global_setting_data->theme_color_2 }} !important;
    }


    element.style {}

    .top ul {
        margin-bottom: 0;
        padding-right: 0;
    }

    .justify-content-end {
        justify-content: flex-end !important;
    }

    .flex-row {
        flex-direction: row !important;
    }

    .d-flex {
        display: flex !important;
    }

    dl,
    ol,
    ul {
        margin-top: 0;
        margin-bottom: 1rem;
    }

    ol,
    ul {
        padding-left: 0px !important;
    }

    .dropdown-menu {
        min-width: fit-content !important;
    }

    .translated-ltr {
        margin-top: -40px;
    }

    .translated-rtl {
        margin-top: -40px;
    }

    .goog-te-banner-frame {
        display: none;
        margin-top: -20px;
    }

    .goog-logo-link {
        display: none !important;
    }

    .goog-te-gadget {
        color: transparent !important;
    }

    #goog-gt-tt {
        display: none !important;
    }

    .VIpgJd-ZVi9od-ORHb-OEVmcd,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd img {
        display: none !important;
    }


    .VIpgJd-ZVi9od-l4eHX-hSRGPd,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd:link,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd:visited,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd:hover,
    .VIpgJd-ZVi9od-l4eHX-hSRGPd:active {
        display: none !important;
    }

    #google_translate_element .goog-te-combo {
        display: none;
    }

    #flag-ar {
        display: none;
    }

    .clickable-flag:hover {
        cursor: pointer;
    }

    .navbar-light .navbar-nav .nav-link {
        font-size: 13px !important;
    }

    .layer-overlay {
        /* .overlay-theme-colored2 */
    }

    .layer-overlay.overlay-theme-colored2::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.8) }} !important;
    }

    .layer-overlay.overlay-theme-colored2-1::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.1) }};
    }

    .layer-overlay.overlay-theme-colored2-2::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.2) }};
    }

    .layer-overlay.overlay-theme-colored2-3::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.3) }};
    }

    .layer-overlay.overlay-theme-colored2-4::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.4) }};
    }

    .layer-overlay.overlay-theme-colored2-5::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.5) }};
    }

    .layer-overlay.overlay-theme-colored2-6::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.6) }};
    }

    .layer-overlay.overlay-theme-colored2-7::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.7) }};
    }

    .layer-overlay.overlay-theme-colored2-8::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.8) }};
    }

    .layer-overlay.overlay-theme-colored2-9::before {
        background-color: {{ hexToRgb($global_setting_data->theme_color_2, 0.9) }};
    
    }

    .btn-theme-colored2 {
        color: #000;
        background-color: #{{ $global_setting_data->theme_color_2 }};
        border-color: #{{ $global_setting_data->theme_color_2 }};
    }

    /* Add smooth transition for the date */
  .owl-item p {
    transition: color 0.5s ease;
  }

  /* Add smooth transition for the title */
  .owl-item h6 {
    transition: color 0.5s ease;
  }

  /* Change the color of the date on hover */
  .owl-item a:hover p {
    color: #{{ $global_setting_data->theme_color_2 }}; /* Replace with the dynamic color */
  }

  /* Change the color of the title on hover */
  .owl-item a:hover h6 {
    color: #{{ $global_setting_data->theme_color_2 }}; /* Replace with the dynamic color */
  }

    .btn-theme-colored2:hover {
        color: #000;
        background-color: #{{ $global_setting_data->theme_color_2 }};
        border-color: #{{ $global_setting_data->theme_color_2 }};
    }

    .btn-check:focus+.btn-theme-colored2,
    .btn-theme-colored2:focus {
        color: #000;
        background-color: #{{ $global_setting_data->theme_color_2 }};
        border-color: #{{ $global_setting_data->theme_color_2 }};
        box-shadow: 0 0 0 0.25rem {{ hexToRgb($global_setting_data->theme_color_2, 0.5) }};
    }

    .btn-check:checked+.btn-theme-colored2,
    .btn-check:active+.btn-theme-colored2,
    .btn-theme-colored2:active,
    .btn-theme-colored2.active,
    .show>.btn-theme-colored2.dropdown-toggle {
        color: #000;
        background-color: #{{ $global_setting_data->theme_color_2 }};
        border-color: #{{ $global_setting_data->theme_color_2 }};
    }

    .btn-check:checked+.btn-theme-colored2:focus,
    .btn-check:active+.btn-theme-colored2:focus,
    .btn-theme-colored2:active:focus,
    .btn-theme-colored2.active:focus,
    .show>.btn-theme-colored2.dropdown-toggle:focus {
        box-shadow: 0 0 0 0.25rem {{ hexToRgb($global_setting_data->theme_color_2, 0.5) }};
    }

    .btn-theme-colored2:disabled,
    .btn-theme-colored2.disabled {
        color: #000;
        background-color: #{{ $global_setting_data->theme_color_2 }};
        border-color: #{{ $global_setting_data->theme_color_2 }};
    }

    /* Basic Styles */
.funfact-item-container {
  position: relative;
  overflow: hidden;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  box-shadow: 0px 0px 0px rgba(0, 0, 0, 0); /* No shadow initially */
}

.funfact-item i, 
.funfact-item h2 {
  transition: all 0.5s ease;
}

/* Animation on Hover */
.funfact-item-container:hover {
  transform: scale(1.05);
  box-shadow: 0px 10px 15px rgba(0, 0, 0, 0.2); /* Shadow on hover */
}

/* Slide in icon on hover */
.funfact-item:hover i {
  transform: translateX(20px);
}

/* Slide in title from opposite direction */
.funfact-item:hover h2 {
  transform: translateX(-20px);
}

.translate_text{
    color: #{{ $global_setting_data->theme_color_2 }} !important ;
}

/* Optional: Adjust floating or positioning issues */
.menuzord-menu li {
    float:  {{$current_short_name === "ar" ? "right" : "left"}} !important;
}

.parallax-section {
  height: 500px;
  background-repeat: no-repeat;
  background-position: center center;
  background-size: cover;
  background-attachment: fixed; /* This makes the parallax effect */
}
</style>
