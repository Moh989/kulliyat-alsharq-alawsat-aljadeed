@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en'; @endphp
@section('page_title',($isEnglish?'Electronic enquiries':'الاستعلامات الإلكترونية').' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$isEnglish?'Electronic enquiries':'الاستعلامات الإلكترونية','eyebrow'=>$isEnglish?'ANSWERS FROM PUBLISHED COLLEGE INFORMATION':'إجابات من المعلومات المنشورة للكلية'])
<section class="meuc-section"><div class="meuc-container meuc-institution-detail">
    <form method="get" role="search" class="meuc-filter-form"><div class="meuc-filter-field meuc-filter-wide"><label for="help-question">{{ $isEnglish?'What would you like to know?':'عن شنو تحب تستفسر؟' }}</label><input type="search" id="help-question" name="q" maxlength="200" value="{{ $query }}" placeholder="{{ $isEnglish?'Admissions, registration, scholarships…':'القبول، التسجيل، المنح…' }}"></div><button class="meuc-button" type="submit">{{ $isEnglish?'Find an answer':'اعرض الإجابة' }}</button></form>
    @foreach($answers as $answer)<article class="meuc-info-card"><h2>{{ $answer->faq_title }}</h2><div class="meuc-rich-text">{!! \App\Support\InstitutionHtml::clean($answer->faq_detail) !!}</div><a class="meuc-text-link" href="{{ route('faq') }}">{{ $isEnglish?'Published college FAQ':'الأسئلة الشائعة المنشورة للكلية' }}</a></article>@endforeach
    @if($answers->isEmpty())<div class="meuc-empty"><p>{{ $isEnglish?'No published answer matches this question. Please contact the relevant office for a confirmed answer.':'ما لقيت إجابة منشورة مطابقة لهذا السؤال. تواصل مع الجهة المختصة حتى تحصل على إجابة مؤكدة.' }}</p><a class="meuc-button" href="{{ route('contact') }}">{{ $isEnglish?'Contact us':'تواصل ويانا' }}</a></div>@endif
</div></section>
@endsection
