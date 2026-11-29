@php
        $slider = \App\Support\HomeSlider::load();
        $slides = \App\Support\HomeSlider::slides($slider, $slider_post_data, $current_short_name, (int) $setting_data->news_ticker_total);
    @endphp
    @include('front.partials.hero-slider')
