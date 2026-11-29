@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',$page_data->about_title.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$page_data->about_title])
<section class="meuc-section"><div class="meuc-container meuc-reading-layout"><article class="meuc-rich-text">@if($bound_resource?->image)<img class="meuc-resource-cover" src="{{ asset($bound_resource->image) }}" alt="{{ $page_data->about_title }}">@endif {!! $page_data->about_detail !!}</article></div></section>
@endsection
