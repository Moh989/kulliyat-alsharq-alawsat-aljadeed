@if($homeCounters['enabled'] && count($homeCounters['visible']) > 0)
@php
    $counterValues = ['students'=>1339,'faculty'=>48,'lecturers'=>35,'staff'=>100,'departments'=>8,'labs'=>$api_analysis_data['labs_count'] ?? '—'];
    if (\App\Support\OfficialContent::ready()) {
        $verifiedValues = \App\Support\OfficialCounters::load();
        $counterYears = collect($verifiedValues)->pluck('reported_year')->filter()->unique()->values();
        foreach (array_keys($counterValues) as $key) $counterValues[$key] = $verifiedValues[$key]['value'] ?? '—';
    }
    $counterEnglish = ['students'=>'Students','faculty'=>'Faculty members','lecturers'=>'Lecturers','staff'=>'Staff members','departments'=>'Academic departments','labs'=>'Laboratories'];
    $counterIcons = ['students'=>'fa-user-graduate','faculty'=>'fa-chalkboard-teacher','lecturers'=>'fa-book-reader','staff'=>'fa-users','departments'=>'fa-university','labs'=>'fa-flask'];
@endphp
<section class="meuc-counters" data-home-section="counters" aria-label="{{ $isEnglish ? 'The college in numbers' : 'الكلية بالأرقام' }}"><div class="meuc-container meuc-counter-grid">
    @foreach($homeCounters['visible'] as $key)<div class="meuc-counter" data-meuc-counter="{{ $key }}"><span class="meuc-counter-icon" aria-hidden="true"><i class="fas {{ $counterIcons[$key] ?? 'fa-star' }}"></i></span><strong>{{ $counterValues[$key] }}</strong><span>{{ $isEnglish ? $counterEnglish[$key] : \App\Support\HomeCounterVisibility::LABELS[$key] }}</span></div>@endforeach
</div>
@if(isset($counterYears)&&$counterYears->isNotEmpty())<p class="meuc-counter-year meuc-container">{{ $isEnglish?'Reported year: ':'العام: ' }}{{ $counterYears->implode('، ') }}</p>@endif
</section>
@endif
