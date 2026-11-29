@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',SIS_LABEL.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>SIS_LABEL,'eyebrow'=>$isEnglish ? 'STUDENT SERVICES' : 'خدمات الطلبة'])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ $isEnglish ? 'CHOOSE YOUR DEPARTMENT' : 'اختر قسمك' }}</p><h2>{{ EDU_DPT }}</h2></div><a class="meuc-button" href="https://erp.meuc.edu.iq/student-portal/" target="_blank" rel="noopener"><i class="fas fa-sign-in-alt" aria-hidden="true"></i>{{ $isEnglish ? 'Student portal login' : 'تسجيل الدخول للبوابة' }}</a></div>
    <div class="meuc-department-grid">@foreach($global_edu_departs as $depart)<a class="meuc-department-card" href="{{ route('sis',$depart->id) }}"><span class="meuc-department-number" aria-hidden="true">{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span class="meuc-department-icon" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$depart])</span><h3>{{ $isEnglish ? ($depart->depart_title_en ?: $depart->depart_title) : $depart->depart_title }}</h3><span class="meuc-read-more">{{ $isEnglish ? 'View student information' : 'عرض معلومات الطلبة' }}</span></a>@endforeach</div>
</div></section>
@endsection
