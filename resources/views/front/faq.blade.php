@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',$page_data->faq_title.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$page_data->faq_title,'intro'=>WELCOME2,'eyebrow'=>$isEnglish ? 'YOUR FIRST STEP' : 'خطوتك الأولى نحو الكلية'])
<section class="meuc-section"><div class="meuc-container meuc-admissions-grid">
    <div class="meuc-admissions-content">
        @if($bound_resource?->image)<img class="meuc-resource-cover" src="{{ asset($bound_resource->image) }}" alt="{{ $page_data->faq_title }}">@endif
        @if(trim(strip_tags((string)$page_data->faq_detail))!=='')<div class="meuc-rich-text meuc-admissions-intro">{!! $page_data->faq_detail !!}</div>@endif
        @if($faq_data->isNotEmpty())<h2 class="meuc-faq-heading">{{ $isEnglish ? 'Your questions, answered' : 'كل ما تحتاج معرفته' }}</h2><div class="meuc-faq-list">
            @foreach($faq_data as $faq)<details class="meuc-faq" id="faq-{{ $faq->id }}" @if($loop->first) open @endif><summary>{{ $faq->faq_title }}</summary><div class="meuc-rich-text">{!! $faq->faq_detail !!}</div></details>@endforeach
        </div>@endif
    </div>
    <aside class="meuc-admissions-aside"><span class="meuc-aside-symbol" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span><h2>{{ $isEnglish ? 'We are with you at the first step' : 'وياك بالخطوة الأولى' }}</h2><p>{{ $isEnglish ? 'Contact the college for the approved admission information.' : 'تواصل مع الكلية للحصول على معلومات القبول والتسجيل المعتمدة.' }}</p><a class="meuc-button meuc-button-gold" href="{{ route('contact') }}">{{ $page_data->contact_title }}</a><a class="meuc-aside-link" href="{{ route('home') }}#academic-departments">{{ EDU_DPT }}</a></aside>
</div></section>
@endsection
