@php
    $languageLinks = [];
    foreach (['ar','en'] as $locale) $languageLinks[$locale] = request()->fullUrlWithQuery(['lang'=>$locale]);
@endphp
<link rel="canonical" href="{{ $languageLinks[$current_short_name] ?? request()->url() }}">
@foreach($languageLinks as $locale=>$href)<link rel="alternate" hreflang="{{ $locale }}" href="{{ $href }}">@endforeach
<link rel="alternate" hreflang="x-default" href="{{ $languageLinks['ar'] }}">
@if(\App\Support\OfficialContent::ready())
@php
    $organization = ['@context'=>'https://schema.org','@type'=>'CollegeOrUniversity','@id'=>url('/').'#college','name'=>$global_web_name,'alternateName'=>'MEUC','url'=>url('/'),'logo'=>asset('uploads/'.$global_setting_data->logo)];
    if($global_setting_data->top_bar_email) $organization['email']=$global_setting_data->top_bar_email;
    if($global_setting_data->top_bar_tel) $organization['telephone']=$global_setting_data->top_bar_tel;
@endphp
<script type="application/ld+json">{!! json_encode($organization,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endif
