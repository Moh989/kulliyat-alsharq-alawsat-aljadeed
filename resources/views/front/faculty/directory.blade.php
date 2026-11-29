@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en';$title=$definition[$isEnglish?1:0]; @endphp
@section('page_title',$title.' | '.$global_web_name)
@section('meta_description',$isEnglish?'Explore the academic profiles, departments and research links of Middle East University College faculty.':'تعرّف على تدريسيي كلية الشرق الأوسط الجامعة، وأقسامهم وملفاتهم الأكاديمية وروابطهم البحثية.')
@section('main_content')
<div class="meuc-faculty-intro"><div class="meuc-container">
    <nav class="meuc-breadcrumb" aria-label="{{ $isEnglish?'Breadcrumb':'مسار الصفحة' }}"><a href="{{ route('home') }}"><i class="fas fa-home" aria-hidden="true"></i>{{ HOME }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span></nav>
    <div class="meuc-faculty-intro-grid"><div><p class="meuc-eyebrow">{{ $isEnglish?'PEOPLE WHO SHAPE OUR COLLEGE':'معرفة تُلهم، وخبرات تصنع الأثر' }}</p><h1>{{ $title }}</h1><p class="meuc-faculty-lead">{{ $isEnglish?'Meet our faculty, explore their academic profiles and connect with their scholarly work across the college departments.':'تعرّف على تدريسيي الكلية، واطّلع على ملفاتهم الأكاديمية وروابطهم البحثية، ضمن دليل يجمع الخبرات في أقسامنا.' }}</p></div>
    <div class="meuc-faculty-totals"><div><strong>{{ $total }}</strong><span>{{ $isEnglish?'Published academic profiles':'ملفاً أكاديمياً منشوراً' }}</span></div><div><strong>{{ $departmentCount }}</strong><span>{{ $isEnglish?'Departments with profiles':'أقسام تضم ملفات منشورة' }}</span></div><span class="meuc-faculty-seal" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span></div></div>
</div></div>
<section class="meuc-section meuc-faculty-directory"><div class="meuc-container">
    <form class="meuc-faculty-search" method="get" role="search" action="{{ route('institution_section','faculty') }}">
        <div class="meuc-faculty-search-input"><label for="faculty-q">{{ $isEnglish?'Find a faculty member':'ابحث عن تدريسي' }}</label><div><i class="fas fa-search" aria-hidden="true"></i><input id="faculty-q" type="search" name="q" value="{{ $query }}" maxlength="150" placeholder="{{ $isEnglish?'Name, department or specialism…':'الاسم، القسم أو التخصص…' }}"></div></div>
        <div class="meuc-filter-field"><label for="faculty-department">{{ $isEnglish?'Academic department':'القسم الأكاديمي' }}</label><select id="faculty-department" name="department"><option value="">{{ $isEnglish?'All departments':'كل الأقسام' }}</option>@foreach($departs as $department)<option value="{{ $department->id }}" @selected($selectedDepartment===$department->id)>{{ $isEnglish?($department->depart_title_en?:$department->depart_title):$department->depart_title }}</option>@endforeach</select></div>
        <button class="meuc-button" type="submit">{{ $isEnglish?'Search profiles':'ابحث عن الملف' }}<i class="fas {{ $isEnglish?'fa-arrow-right':'fa-arrow-left' }}" aria-hidden="true"></i></button>
    </form>
    <nav class="meuc-faculty-departments" aria-label="{{ $isEnglish?'Filter profiles by department':'تصفية البروفايلات حسب القسم' }}">
        <a class="{{ $selectedDepartment===null?'is-active':'' }}" href="{{ route('institution_section',['section'=>'faculty','q'=>$query?:null]) }}" @if($selectedDepartment===null) aria-current="page" @endif><span>{{ $isEnglish?'All faculty':'جميع التدريسيين' }}</span><b>{{ $total }}</b></a>
        @foreach($departs as $department)@if(($counts[$department->id]??0)>0)<a class="{{ $selectedDepartment===$department->id?'is-active':'' }}" href="{{ route('institution_section',['section'=>'faculty','department'=>$department->id,'q'=>$query?:null]) }}" @if($selectedDepartment===$department->id) aria-current="page" @endif><span>{{ $isEnglish?($department->depart_title_en?:$department->depart_title):$department->depart_title }}</span><b>{{ $counts[$department->id] }}</b></a>@endif
@endforeach
    </nav>
    <div class="meuc-faculty-results-heading"><div><p class="meuc-eyebrow">{{ $isEnglish?'OUR ACADEMIC COMMUNITY':'مجتمعنا الأكاديمي' }}</p><h2>{{ $selectedDepartmentModel?($isEnglish?($selectedDepartmentModel->depart_title_en?:$selectedDepartmentModel->depart_title):$selectedDepartmentModel->depart_title):($isEnglish?'Faculty members':'الهيئة التدريسية') }}</h2></div><div><span>{{ $isEnglish?'Matching profiles:':'الملفات المطابقة:' }} <strong>{{ $items->total() }}</strong></span>@if($query!==''||$selectedDepartment!==null)<a class="meuc-text-link" href="{{ route('institution_section','faculty') }}">{{ $isEnglish?'Clear filters':'إلغاء التصفية' }}</a>@endif</div></div>
    <div class="meuc-faculty-grid">@foreach($items as $member)@include('front.faculty.card')@endforeach</div>
    @if($items->isEmpty())<div class="meuc-empty"><i class="fas fa-search" aria-hidden="true"></i><h3>{{ $isEnglish?'No matching profiles':'ماكو ملفات مطابقة للبحث' }}</h3><p>{{ $isEnglish?'Try a different name or choose another department.':'جرّب كتابة جزء من الاسم، أو اختَر قسماً آخر.' }}</p><a class="meuc-button" href="{{ route('institution_section','faculty') }}">{{ $isEnglish?'View all faculty':'عرض جميع التدريسيين' }}</a></div>@endif
    <div class="meuc-pagination">{{ $items->links() }}</div>
</div></section>
@endsection
