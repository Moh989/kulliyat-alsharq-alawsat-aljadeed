@extends('front.layout.app')
@php
$isEnglish=session('session_short_name',$global_short_name)==='en';
$title=$isEnglish?'Bologna Process':'مسار بولونيا';
$guides=\App\Models\InstitutionalResource::published()->where('slug','like','document-69-%')->orderBy('slug')->get();
@endphp
@section('page_title',$title.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$title,'eyebrow'=>$isEnglish?'STUDY AND COURSE GUIDES':'الدراسة والمقررات'])
<section class="meuc-section"><div class="meuc-container">
<div class="meuc-section-heading"><h2>{{ $isEnglish?'Guides and system access':'الأدلة والدخول إلى النظام' }}</h2><a class="meuc-button" href="https://meuc.bis.edu.iq/" target="_blank" rel="noopener noreferrer">{{ $isEnglish?'Open the Bologna system':'الدخول إلى نظام بولونيا' }}</a></div>
<div class="meuc-resource-grid">@foreach($guides as $guide)<a class="meuc-resource" href="{{ route('institution_resource',$guide->slug) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i><span>{{ $isEnglish?$guide->title_en:$guide->title_ar }}</span></a>@endforeach</div>
</div></section>
@endsection
