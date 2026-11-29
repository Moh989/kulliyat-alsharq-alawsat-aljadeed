@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title','انجازات علمية | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>'انجازات علمية','intro'=>'بعض الانجازات العلمية','eyebrow'=>$isEnglish ? 'ACADEMIC ACHIEVEMENTS' : 'مسيرة علمية مستمرة'])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-feature-banner meuc-feature-banner--campus"><img src="{{ asset(\App\Support\CampusPhoto::path()) }}" alt="{{ $isEnglish ? 'Middle East University College facade' : 'واجهة كلية الشرق الأوسط الجامعة' }}" width="3838" height="2558" loading="lazy"></div>

    <h2 class="sr-only">النشاطات العلمية المقامة في الكلية</h2>
    <div class="meuc-stat-grid">
        <div class="meuc-stat-card"><i class="fas fa-microphone-alt" aria-hidden="true"></i><strong>1</strong><span>المؤتمرات المقامة في الكلية</span></div>
        <div class="meuc-stat-card"><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i><strong>39</strong><span>الورش المقامة في الكلية</span></div>
        <div class="meuc-stat-card"><i class="fas fa-users" aria-hidden="true"></i><strong>41</strong><span>الندوات المقامة في الكلية</span></div>
    </div>

    <div class="meuc-info-grid">
        <section class="meuc-info-card is-wide">
            <h3><i class="fas fa-book" aria-hidden="true"></i>الكتب والبحوث</h3>
            <h4>الكتب المشتركة والمنفردة</h4>
            <ul class="meuc-count-list"><li>الغير مقوم علميا - المؤلف العلمي <b>3</b></li></ul>
            <h4>البحوث المشتركة</h4>
            <ul class="meuc-count-list">
                <li>باحث عدد 4 وأكثر - البحوث المشتركة ليست ضمن التصنيف <b>1</b></li>
                <li>باحث عدد 4 وأكثر - البحوث المشتركة ضمن تصنيف تومسن <b>1</b></li>
                <li>باحث عدد 3 - البحوث المشتركة ليست ضمن التصنيفين <b>4</b></li>
                <li>باحث عدد 2 - البحوث المشتركة ليست ضمن التصنيفين السابقين <b>65</b></li>
                <li>باحث عدد 2 - البحوث المشتركة في مجلة ذات التصنيف <b>10</b></li>
                <li>باحث عدد 2 - البحوث المشتركة ضمن تصنيف تومسن <b>7</b></li>
            </ul>
            <h4>البحوث المنفردة</h4>
            <ul class="meuc-count-list">
                <li>البحوث المنفردة ليست ضمن التصنيفين السابقين <b>37</b></li>
                <li>البحوث المنفردة في مجلة ذات التصنيف العالمي <b>2</b></li>
            </ul>
        </section>
        <section class="meuc-info-card">
            <h3><i class="fas fa-award" aria-hidden="true"></i>الالقاب العلمية</h3>
            <ul class="meuc-count-list">
                <li>مدرس مساعد <b>55</b></li>
                <li>مدرس <b>44</b></li>
                <li>استاذ مساعد <b>32</b></li>
                <li>استاذ <b>6</b></li>
            </ul>
        </section>
        <section class="meuc-info-card">
            <h3><i class="fas fa-graduation-cap" aria-hidden="true"></i>الشهادة</h3>
            <ul class="meuc-count-list">
                <li>دبلوم عالي <b>1</b></li>
                <li>ماجستير <b>70</b></li>
                <li>دكتوراه <b>66</b></li>
            </ul>
        </section>
        <section class="meuc-info-card is-wide">
            <h3><i class="fas fa-chart-line" aria-hidden="true"></i>التدريسين والدرجات العلمية</h3>
            <ul class="meuc-count-list">
                <li>التدريسين الحاصلين على درجة 59 فاقل <b>2</b></li>
                <li>التدريسين الحاصلين على درجة (60_69) <b>10</b></li>
                <li>التدريسين الحاصلين على درجة (70_79) <b>45</b></li>
                <li>التدريسين الحاصلين على درجة (80_89) <b>46</b></li>
                <li>التدريسين الحاصلين على درجة (90_100) <b>29</b></li>
                <li>التدريسين المقيمين في النظام <b>137</b></li>
            </ul>
        </section>
    </div>
</div></section>
@endsection
