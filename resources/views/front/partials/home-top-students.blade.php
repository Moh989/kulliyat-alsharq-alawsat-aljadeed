@if($studentDirectory['entries']->isNotEmpty())
@php $studentFilterUrl=fn($year,$department)=>route('home',array_replace(request()->query(),['student_year'=>$year,'student_department'=>$department])).'#top-students'; @endphp
<section id="top-students" class="meuc-section meuc-home-top-students" data-home-section="top-students" aria-labelledby="top-students-title" data-top-students data-selected-year="{{ $studentDirectory['year'] }}" data-selected-department="{{ $studentDirectory['department'] }}">
    <div class="meuc-container">
        <div class="meuc-section-heading">
            <div><p class="meuc-eyebrow">{{ \App\Support\SiteContent::homeEyebrow('top_students',$isEnglish) }}</p><h2 id="top-students-title">{{ \App\Support\SiteContent::homeTitle('top_students',$isEnglish) }}</h2></div>
            <div class="meuc-student-navigation" data-student-navigation hidden>
                <button type="button" class="meuc-student-step" data-student-prev aria-controls="top-student-track" aria-label="{{ $isEnglish?'Previous students':'الطلبة السابقون' }}"><i class="fas {{ $isEnglish?'fa-arrow-left':'fa-arrow-right' }}" aria-hidden="true"></i></button>
                <button type="button" class="meuc-student-step" data-student-next aria-controls="top-student-track" aria-label="{{ $isEnglish?'Next students':'الطلبة التاليون' }}"><i class="fas {{ $isEnglish?'fa-arrow-right':'fa-arrow-left' }}" aria-hidden="true"></i></button>
            </div>
        </div>
        <div class="meuc-student-filters" data-student-filters>
            <div class="meuc-student-filter-row">
                <p class="meuc-student-filter-label" id="student-year-label">{{ $isEnglish ? 'Academic year' : 'العام الدراسي' }}</p>
                <nav class="meuc-student-filter-options" aria-labelledby="student-year-label">
                @foreach(array_merge(['all'],$studentDirectory['years']) as $year)
                    @php $yearLabel=$year==='all'?($isEnglish?'All years':'كل الأعوام'):($year==='unclassified'?($isEnglish?'Year unspecified':'عام غير محدد'):$year); @endphp
                    <a class="meuc-student-filter-button" href="{{ $studentFilterUrl($year,$studentDirectory['department']) }}" data-student-filter="year" data-filter-value="{{ $year }}" aria-current="{{ $studentDirectory['year']===$year?'true':'false' }}"><bdi>{{ $yearLabel }}</bdi></a>
                @endforeach
                </nav>
            </div>
            <div class="meuc-student-filter-row">
                <p class="meuc-student-filter-label" id="student-department-label">{{ $isEnglish ? 'Department' : 'القسم' }}</p>
                <nav class="meuc-student-filter-options" aria-labelledby="student-department-label">
                @foreach(array_merge(['all'=>$isEnglish?'All departments':'كل الأقسام'],$studentDirectory['departments']) as $key=>$label)
                    <a class="meuc-student-filter-button" href="{{ $studentFilterUrl($studentDirectory['year'],$key) }}" data-student-filter="department" data-filter-value="{{ $key }}" aria-current="{{ $studentDirectory['department']===$key?'true':'false' }}"><span>{{ $label }}</span></a>
                @endforeach
                </nav>
            </div>
        </div>
        <div class="meuc-student-results-bar">
        <p class="meuc-student-results" role="status" aria-live="polite" aria-atomic="true" data-student-status>
            {{ $isEnglish ? 'Students:' : 'الطلبة:' }} <span data-student-count>{{ $studentDirectory['visible_count'] }}</span>
        </p>
            <a class="meuc-student-reset" href="{{ $studentFilterUrl('all','all') }}" data-student-reset>{{ $isEnglish ? 'Reset filters' : 'إعادة الضبط' }}</a>
        </div>
        <div class="meuc-student-grid meuc-student-track" id="top-student-track" data-student-track tabindex="0" role="region" aria-label="{{ $isEnglish?'Top students — scroll to browse':'الطلبة الأوائل — اسحب للتصفح' }}" @if(!$studentDirectory['visible_count']) hidden @endif>
            @foreach($studentDirectory['entries'] as $entry)
                @php
                    $student = $entry['model'];
                    $photo = $student->photo && basename($student->photo) === $student->photo && is_file(public_path('uploads/top_students/'.$student->photo)) ? 'uploads/top_students/'.$student->photo : null;
                @endphp
                <article class="meuc-student-card" data-student-card data-year="{{ $entry['year'] }}" data-department="{{ $entry['department_key'] }}" @if(!$entry['visible']) hidden @endif>
                    <div class="meuc-student-portrait">
                        @if($photo)<a href="{{ asset($photo) }}" target="_blank" rel="noopener" aria-label="{{ $isEnglish ? 'View student image' : 'عرض صورة الطالب' }}"><img loading="lazy" src="{{ asset($photo) }}" alt="{{ $entry['name'] }}" width="360" height="360"></a>
                        @else<span class="meuc-student-placeholder" aria-hidden="true"><i class="fas fa-user-graduate"></i></span>@endif
                        @if($entry['rank'])<span class="meuc-student-rank"><i class="fas fa-award" aria-hidden="true"></i>{{ $isEnglish ? 'Rank '.$entry['rank'] : 'المرتبة '.$entry['rank'] }}</span>@endif
                    </div>
                    <div class="meuc-student-caption"><h3>{{ $entry['name'] }}</h3>
                    @if($entry['department'])<p>{{ $entry['department'] }}</p>@endif
                    @if($entry['year'] !== 'unclassified')<p class="meuc-student-year"><span class="sr-only">{{ $isEnglish ? 'Academic year' : 'العام الدراسي' }}</span><bdi>{{ $entry['year'] }}</bdi></p>@endif
                    @if(is_numeric($student->gpa))<p class="meuc-student-gpa">{{ $isEnglish ? 'Average' : 'المعدل' }} <strong><bdi>{{ number_format((float) $student->gpa, 2) }}%</bdi></strong></p>@endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="meuc-empty meuc-student-empty" data-student-empty @if($studentDirectory['visible_count'] > 0) hidden @endif>
            <i class="fas fa-user-graduate" aria-hidden="true"></i><p>{{ $isEnglish ? 'No students match this academic year and department.' : 'لا توجد نتائج لهذا العام الدراسي والقسم. جرّب اختياراً آخر.' }}</p>
        </div>
    </div>
</section>
@endif
