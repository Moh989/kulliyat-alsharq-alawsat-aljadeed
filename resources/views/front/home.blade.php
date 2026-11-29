@extends('front.layout.app')
@php
    $current_short_name = session('session_short_name', $global_short_name);
    $isEnglish = $current_short_name === 'en';
    $homePage = \App\Models\Page::where('language_id', $global_language_data->firstWhere('short_name', $current_short_name)->id)->first();
    $meucRankingTranslations = json_decode((string) ($setting_data->home_ranking_titles ?? ''), true) ?? [];
    $meucRankingTitles = $meucRankingTranslations[$current_short_name] ?? [];
    $mission = $isEnglish ? $setting_data->home_mission_en : $setting_data->home_mission;
    $overview = $isEnglish ? $setting_data->ranking_overview_text_en : $setting_data->ranking_overview_text;
    $homeDepartsData = \App\Support\HomeDepartments::load();
    $homeDeparts = $homeDepartsData['enabled'] ? \App\Support\HomeDepartments::arrange($global_edu_departs, $homeDepartsData) : collect();
@endphp
@section('main_content')
<div class="main-content-area">
    @foreach(\App\Support\SiteContent::home() as $blockKey=>$homeBlock)
        @if($homeBlock['enabled'])
            @include('front.home-blocks.'.$blockKey)
        @endif
    @endforeach
</div>
@endsection
