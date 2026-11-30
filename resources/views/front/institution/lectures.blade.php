@extends('front.layout.app')
@php
    $isEnglish = session('session_short_name', $global_short_name) === 'en';
    $title = $definition[$isEnglish ? 1 : 0];
    $filtered = $query !== '' || $selectedDepartment !== null || $selectedLecturer !== '';
    // Arabic counted nouns: 1 and 2 have their own forms, 3–10 take the plural, 11 and above the singular.
    $noun = fn (int $n, array $ar, array $en) => $isEnglish ? $en[$n === 1 ? 0 : 1] : ($n === 1 ? $ar[0] : ($n === 2 ? $ar[1] : ($n >= 3 && $n <= 10 ? $ar[2] : $ar[3])));
    $lectureCount = fn (int $n) => $isEnglish ? $n.' '.($n === 1 ? 'lecture' : 'lectures')
        : ($n === 1 ? 'محاضرة واحدة' : ($n === 2 ? 'محاضرتان' : $n.' '.($n <= 10 ? 'محاضرات' : 'محاضرة')));
@endphp
@section('page_title', $title.' | '.$global_web_name)
@section('meta_description', $isEnglish ? 'Study lectures published by Middle East University College faculty, by department, to view or download.' : 'المحاضرات الدراسية التي ينشرها تدريسيو كلية الشرق الأوسط الجامعة، مرتبة حسب القسم وجاهزة للعرض والتنزيل.')
@section('main_content')
@include('front.partials.page-heading', ['title' => $title, 'eyebrow' => $isEnglish ? 'FACULTY' : 'التدريسيون'])
<section class="meuc-section meuc-lectures"><div class="meuc-container">
    <div class="meuc-lectures-top">
        <p class="meuc-lectures-lead">{{ $isEnglish ? 'Lectures shared by our faculty, arranged by department. Open a PDF in the browser or download any file.' : 'محاضرات يشاركها تدريسيو الكلية، مرتبة حسب القسم. افتح ملفات PDF في المتصفح أو نزّل أي ملف.' }}</p>
        <dl class="meuc-lectures-totals">
            <div><dt>{{ $noun($totals['lectures'], ['محاضرة', 'محاضرتان', 'محاضرات', 'محاضرة'], ['lecture', 'lectures']) }}</dt><dd>{{ $totals['lectures'] }}</dd></div>
            <div><dt>{{ $noun($totals['departments'], ['قسم', 'قسمان', 'أقسام', 'قسماً'], ['department', 'departments']) }}</dt><dd>{{ $totals['departments'] }}</dd></div>
            <div><dt>{{ $noun($totals['lecturers'], ['تدريسي', 'تدريسيان', 'تدريسيين', 'تدريسياً'], ['lecturer', 'lecturers']) }}</dt><dd>{{ $totals['lecturers'] }}</dd></div>
        </dl>
    </div>

    @if($totals['lectures'] > 0)
    <form class="meuc-filter-form is-compact meuc-lectures-filter" method="get" role="search" action="{{ route('institution_section', 'lectures') }}">
        <div class="meuc-filter-field"><label for="lectures-q">{{ $isEnglish ? 'Lecture or lecturer' : 'المحاضرة أو التدريسي' }}</label><input id="lectures-q" name="q" type="search" maxlength="150" value="{{ $query }}" placeholder="{{ $isEnglish ? 'e.g. human rights' : 'مثال: حقوق الانسان' }}"></div>
        <div class="meuc-filter-field"><label for="lectures-department">{{ $isEnglish ? 'Department' : 'القسم' }}</label><select id="lectures-department" name="department"><option value="">{{ $isEnglish ? 'All departments' : 'كل الأقسام' }}</option>@foreach($departmentOptions as $id => $label)<option value="{{ $id }}" @selected($selectedDepartment === $id)>{{ $label }}</option>@endforeach</select></div>
        <div class="meuc-filter-field"><label for="lectures-lecturer">{{ $isEnglish ? 'Lecturer' : 'التدريسي' }}</label><select id="lectures-lecturer" name="lecturer"><option value="">{{ $isEnglish ? 'All lecturers' : 'كل التدريسيين' }}</option>@foreach($lecturerOptions as $key => $label)<option value="{{ $key }}" @selected($selectedLecturer === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="meuc-filter-actions"><button class="meuc-button" type="submit">{{ $isEnglish ? 'Search' : 'بحث' }}</button>@if($filtered)<a class="meuc-text-link" href="{{ route('institution_section', 'lectures') }}">{{ $isEnglish ? 'Reset' : 'إعادة الضبط' }}</a>@endif</div>
    </form>
    @if($filtered)<p class="meuc-result-count" role="status">{{ $isEnglish ? 'Matching lectures' : 'المحاضرات المطابقة' }}: <strong>{{ $matchCount }}</strong></p>@endif
    @endif

    @foreach($groups as $group)
    <section class="meuc-lecture-group" aria-labelledby="lecture-group-{{ $loop->iteration }}">
        <header class="meuc-lecture-group-head"><h2 id="lecture-group-{{ $loop->iteration }}">{{ $group['title'] }}</h2><span>{{ $lectureCount($group['lectures']->count()) }}</span></header>
        <ul class="meuc-lecture-list">
            @foreach($group['lectures'] as $lecture)@include('front.partials.lecture-row', ['lecture' => $lecture])@endforeach
        </ul>
    </section>
    @endforeach

    @if($groups->isEmpty())
    <div class="meuc-empty"><i class="fas fa-book-open" aria-hidden="true"></i>
        @if($filtered)<h2>{{ $isEnglish ? 'No matching lectures' : 'لا توجد محاضرات مطابقة' }}</h2><p>{{ $isEnglish ? 'Try another word, or choose a different department or lecturer.' : 'جرّب كلمة أخرى، أو اختر قسماً أو تدريسياً آخر.' }}</p><a class="meuc-button" href="{{ route('institution_section', 'lectures') }}">{{ $isEnglish ? 'View all lectures' : 'عرض جميع المحاضرات' }}</a>
        @else<h2>{{ $isEnglish ? 'No lectures published yet' : 'لم تُنشر محاضرات بعد' }}</h2>@endif
    </div>
    @endif
</div></section>
@endsection
