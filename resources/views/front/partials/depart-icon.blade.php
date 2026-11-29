@php
    // Choose a recognisable icon from the department's Arabic or English title.
    $iconTitle = mb_strtolower(trim(($depart->depart_title ?? '').' '.($depart->depart_title_en ?? '')));
    $iconMap = [
        'fa-tooth' => ['أسنان','اسنان','dent'],
        'fa-prescription-bottle-alt' => ['صيدل','pharm'],
        'fa-microscope' => ['مختبر','تحليلات','laborator','analysis'],
        'fa-dna' => ['علوم الحياة','أحياء','احياء','حياتية','biolog','life scien'],
        'fa-laptop-code' => ['حاسوب','حاسبات','برمجيات','معلومات','comput','software','informat'],
        'fa-balance-scale' => ['قانون','حقوق','law'],
        'fa-calculator' => ['محاسب','account'],
        'fa-briefcase' => ['إدارة','ادارة','اعمال','أعمال','business','manag'],
        'fa-heartbeat' => ['تمريض','nurs'],
        'fa-syringe' => ['تخدير','anesth'],
        'fa-x-ray' => ['أشعة','اشعة','radiol'],
        'fa-language' => ['لغة','اللغة','انكليزي','english','language'],
        'fa-cogs' => ['هندسة','engineer'],
        'fa-stethoscope' => ['طب','medic','health'],
    ];
    $iconClass = 'fa-university';
    foreach ($iconMap as $candidate => $keywords) {
        foreach ($keywords as $keyword) { if (str_contains($iconTitle, $keyword)) { $iconClass = $candidate; break 2; } }
    }
@endphp
<i class="fas {{ $iconClass }}"></i>
