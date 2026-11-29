@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en'; @endphp
@section('page_title',($isEnglish?'College directory':'دليل الكلية').' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$isEnglish?'College directory':'دليل الكلية','eyebrow'=>$isEnglish?'INFORMATION AND SERVICES':'المعلومات والخدمات'])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-resource-grid">
        @foreach($sections as $slug=>$definition)
            @php $count=collect($definition[2])->sum(fn($kind)=>$counts[$kind]??0); @endphp
            @if($count > 0 || $slug==='statistics')<a class="meuc-resource" href="{{ route('institution_section',$slug) }}"><i class="fas {{ ['faculty'=>'fa-chalkboard-teacher','library'=>'fa-book','statistics'=>'fa-chart-bar','research'=>'fa-microscope','services'=>'fa-laptop','calendar'=>'fa-calendar-alt','programmes'=>'fa-graduation-cap','sustainability'=>'fa-leaf'][$slug]??'fa-folder-open' }}" aria-hidden="true"></i><span>{{ $definition[$isEnglish?1:0] }}</span></a>@endif
        @endforeach
        <a class="meuc-resource" href="{{ route('graduates') }}"><i class="fas fa-user-graduate" aria-hidden="true"></i><span>{{ $isEnglish?'Graduate directory':'دليل الخريجين' }}</span></a>
        <a class="meuc-resource" href="{{ route('institution_help') }}"><i class="fas fa-comments" aria-hidden="true"></i><span>{{ $isEnglish?'Electronic enquiries':'الاستعلامات الإلكترونية' }}</span></a>
    </div>
</div></section>
@endsection
