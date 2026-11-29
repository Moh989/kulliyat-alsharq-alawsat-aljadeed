@extends('front.layout.app')
@php
    $current_short_name = session('session_short_name', $global_short_name);
    $isEnglish = $current_short_name === 'en';
    if ($depart_name == 'قسم الصيدلة' || $depart_name == 'قسم طب الاسنان') {
        $stage_labels = [1 => 'الأولى', 2 => 'الثانية', 3 => 'الثالثة', 4 => 'الرابعة', 5 => 'الخامسة'];
    } else {
        $stage_labels = [1 => 'الأولى', 2 => 'الثانية', 3 => 'الثالثة', 4 => 'الرابعة'];
    }
    $sisTitle = SIS_LABEL.' / '.$depart_name;
@endphp
@section('page_title',$sisTitle.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$sisTitle,'trail'=>[SIS_LABEL=>route('sis_home')],'eyebrow'=>$isEnglish ? 'STUDENT INFORMATION' : 'معلومات الطلبة'])
<section class="meuc-section"><div class="meuc-container">
    <form method="GET" action="{{ url()->current() }}" class="meuc-filter-form is-compact">
        <div class="meuc-filter-field">
            <label for="stage">{{ $isEnglish ? 'Stage' : 'المرحلة' }}</label>
            <select name="stage" id="stage">
                <option value="">{{ $isEnglish ? 'All' : 'الجميع' }}</option>
                @foreach($stage_labels as $number => $label)
                    <option value="{{ $number }}" {{ request('stage') == $number ? 'selected' : '' }}>{{ $isEnglish ? ['First','Second','Third','Fourth','Fifth','Sixth'][$number-1] : $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="meuc-filter-field">
            <label for="study_type">{{ $isEnglish ? 'Study type' : 'نوع الدراسة' }}</label>
            <select name="study_type" id="study_type">
                <option value="">{{ $isEnglish ? 'All' : 'الجميع' }}</option>
                <option value="صباحي" {{ request('study_type') == 'صباحي' ? 'selected' : '' }}>{{ $isEnglish ? 'Morning' : 'صباحي' }}</option>
                <option value="مسائي" {{ request('study_type') == 'مسائي' ? 'selected' : '' }}>{{ $isEnglish ? 'Evening' : 'مسائي' }}</option>
            </select>
        </div>
        <div class="meuc-filter-field">
            <label for="graduated">{{ $isEnglish ? 'Status' : 'الحالة' }}</label>
            <select name="graduated" id="graduated">
                <option value="">{{ $isEnglish ? 'All' : 'الجميع' }}</option>
                <option value="0" {{ request('graduated') === '0' ? 'selected' : '' }}>{{ $isEnglish ? 'Currently enrolled' : 'مستمر بالدراسة' }}</option>
                <option value="1" {{ request('graduated') == '1' ? 'selected' : '' }}>{{ $isEnglish ? 'Graduated' : 'خريج' }}</option>
            </select>
        </div>
        <div class="meuc-filter-actions"><button type="submit" class="meuc-button"><i class="fas fa-filter" aria-hidden="true"></i> {{ $isEnglish ? 'Search' : 'بحث' }}</button></div>
    </form>

    @if($students->count())
        <div class="meuc-student-grid">
            @foreach($students as $student)
            <article class="meuc-student-card">
                <img src="{{ $student['image'] ? $student['image'] : asset('uploads/default.png') }}" alt="" loading="lazy" width="300" height="300">
                <h3>{{ $student['student_name'] }}</h3>
                <p><i class="fas fa-school" aria-hidden="true"></i> {{ $student['current_program'] }}</p>
                <p>{{ $student['current_student_category'] }}</p>
                @if(isset($student['stage']))<span class="meuc-chip">{{ $isEnglish ? 'Stage' : 'المرحلة' }}: {{ $stage_labels[$student['stage']] ?? $student['stage'] }}</span>@endif
            </article>
            @endforeach
        </div>
        <div class="meuc-pagination">{{ $students->links() }}</div>
    @else
        <div class="meuc-empty"><i class="fas fa-user-graduate" aria-hidden="true"></i><p>{{ $isEnglish ? 'No student records match these filters right now.' : 'لا توجد بيانات طلبة مطابقة لهذه الخيارات حالياً.' }}</p><a class="meuc-text-link" href="{{ route('sis_home') }}">{{ SIS_LABEL }}</a></div>
    @endif
</div></section>
@endsection
