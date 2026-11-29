<footer class="meuc-footer" id="footer">
    <div class="meuc-container meuc-footer-grid">
        <div class="meuc-footer-brand">
            <a class="meuc-brand" href="{{ route('home') }}"><img src="{{ asset('uploads/'.$global_setting_data->logo) }}" width="72" height="72" alt="" loading="lazy"><strong>{{ $global_web_name }}</strong></a>
            <p>{!! nl2br(e(\App\Support\SiteContent::footerText($isEnglish))) !!}</p>
            <span class="meuc-footer-place"><i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ $isEnglish ? 'Baghdad, Iraq' : 'بغداد، العراق' }}</span>
            @if($global_setting_data->top_bar_social_media_status === 'Show')<div class="meuc-socials">
                @foreach(['facebook'=>['https://facebook.com/','Facebook','fa-facebook-f'],'instagram'=>['https://www.instagram.com/','Instagram','fa-instagram'],'youtube'=>['https://www.youtube.com/','YouTube','fa-youtube'],'linkedin'=>['https://www.linkedin.com/','LinkedIn','fa-linkedin-in']] as $network=>$link)
                @if($global_setting_data->{'top_bar_'.$network})<a href="{{ $link[0].$global_setting_data->{'top_bar_'.$network} }}" target="_blank" rel="noopener" aria-label="{{ $link[1] }}"><i class="fab {{ $link[2] }}" aria-hidden="true"></i></a>@endif
                @endforeach
            </div>@endif
        </div>
        <div><h2>{{ FOOTER_COL_2_HEADING }}</h2>
            @if($organizationResource=\App\Support\SiteContent::bound('organization'))<a class="meuc-footer-organization" href="{{ route('institution_resource',$organizationResource->slug) }}"><i class="fas fa-sitemap" aria-hidden="true"></i><span>{{ $isEnglish?'College organizational chart':'الهيكل التنظيمي للكلية' }}</span><i class="fas {{ $isEnglish?'fa-arrow-right':'fa-arrow-left' }}" aria-hidden="true"></i></a>@endif
            <ul class="meuc-footer-links">
            <li><a href="{{ route('home') }}">{{ HOME }}</a></li>
            @foreach(['about','faq','terms','privacy','disclaimer','contact'] as $page)
            @if($page_data && $page_data->{$page.'_status'} === 'Show')<li><a href="{{ route($page) }}">{{ $page_data->{$page.'_title'} }}</a></li>@endif
            @endforeach
            <li><a href="{{ route('sitemap_page') }}">{{ SITEMAP }}</a></li>
            <li><a href="{{ route('institution_directory') }}">{{ $isEnglish ? 'College directory and services' : 'دليل الكلية وخدماتها' }}</a></li>
            @if(array_key_exists('repository',\App\Support\InstitutionCatalog::sections()))<li><a href="{{ route('institution_section','repository') }}">{{ \App\Support\InstitutionCatalog::sections()['repository'][$isEnglish?1:0] }}</a></li>@endif

        </ul></div>
        <div><h2>{{ FOOTER_COL_3_HEADING }}</h2>
            <p class="meuc-footer-address"><i class="fas fa-map-marked-alt" aria-hidden="true"></i><span>{{ \App\Support\SiteContent::address($isEnglish) }}</span></p>
            @if($global_setting_data->top_bar_email_status === 'Show')<a class="meuc-contact-line" href="mailto:{{ $global_setting_data->top_bar_email }}"><i class="fas fa-envelope" aria-hidden="true"></i><span>{{ $global_setting_data->top_bar_email }}</span></a>@endif
            @if($global_setting_data->top_bar_tel)<a class="meuc-contact-line" href="tel:{{ $global_setting_data->top_bar_tel }}"><i class="fas fa-phone-alt" aria-hidden="true"></i><span>{{ $global_setting_data->top_bar_tel }}</span></a>@endif
            <a class="meuc-map-link" href="{{ \App\Support\SiteContent::mapUrl() }}" target="_blank" rel="noopener"><i class="fas fa-location-arrow" aria-hidden="true"></i>{{ $isEnglish ? 'Find us on the map' : 'موقع الكلية على الخريطة' }}</a>
        </div>
        <div><h2>{{ FOOTER_COL_4_HEADING }}</h2><p>{{ NEWSLETTER_TEXT }}</p>
            <form action="{{ route('subscribe') }}" method="post" class="form_subscribe_ajax meuc-newsletter">@csrf
                <label class="sr-only" for="newsletter-email">{{ EMAIL_ADDRESS }}</label>
                <input id="newsletter-email" type="email" name="email" placeholder="{{ EMAIL_ADDRESS }}" required autocomplete="email">
                <button class="meuc-button meuc-button-gold" type="submit">{{ SUBSCRIBE_NOW }}</button>
                <p class="meuc-form-feedback" role="status" aria-live="polite"></p>
            </form>
        </div>
    </div>
    <div class="meuc-container meuc-footer-bottom"><span>© {{ date('Y') }} {{ $global_web_name }} — {{ $isEnglish ? 'All rights reserved' : 'جميع الحقوق محفوظة' }}</span><div>
@if(array_key_exists('related-sites',\App\Support\InstitutionCatalog::sections()))<a href="{{ \App\Support\DynamicPageLinks::sourceUrl(64,route('institution_section','related-sites')) }}">{{ \App\Support\InstitutionCatalog::sections()['related-sites'][$isEnglish?1:0] }}</a>@endif
</div></div>
</footer>
