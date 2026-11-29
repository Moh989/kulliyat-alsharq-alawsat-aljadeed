@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en'; @endphp
@section('page_title',($isEnglish?'Student affairs':'شؤون الطلبة').' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$isEnglish?'Student affairs':'شؤون الطلبة','eyebrow'=>$isEnglish?'STUDENT GUIDES AND SERVICES':'أدلة الطلبة وخدماتهم','intro'=>$isEnglish?'Access study services, regulations, admissions and campus information.':'وصول مباشر إلى الخدمات الدراسية والأدلة والتعليمات والقبول والحياة الجامعية.'])
<div class="meuc-container meuc-student-hub">
    @foreach($studentGroups as $key=>$group)
    <section class="meuc-section" aria-labelledby="student-group-{{ $key }}">
        <div class="meuc-section-heading"><h2 id="student-group-{{ $key }}"><i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i> {{ $group['title'] }}</h2></div>
        <div class="meuc-resource-grid">
            @foreach($group['items'] as $link)
            <a class="meuc-resource" href="{{ $link['url'] }}"><i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i><span>{{ $link['title'] }}@if($link['context'])<small>{{ $link['context'] }}</small>@endif</span></a>
            @endforeach
        </div>
    </section>
    @endforeach
</div>
@endsection
