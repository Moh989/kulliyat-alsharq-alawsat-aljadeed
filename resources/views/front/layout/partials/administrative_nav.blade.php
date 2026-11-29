@php
    $countDepartments = function ($items) use (&$countDepartments) {
        return $items->sum(fn($item) => 1 + $countDepartments($item->childrenRecursive));
    };
    $administrativeTotal = $countDepartments($global_mng_departs);
@endphp
<div class="meuc-admin-panel" aria-labelledby="administrative-menu-title">
    <div class="meuc-admin-panel-top">
    <div class="meuc-admin-panel-heading">
        <span class="meuc-admin-panel-mark" aria-hidden="true"><i class="fas fa-sitemap"></i></span>
        <div><strong id="administrative-menu-title">{{ $isEnglish ? 'College administration' : 'تشكيلات الكلية الإدارية' }}</strong><p>{{ $isEnglish ? 'Departments, divisions and units' : 'الأقسام والشعب والوحدات التابعة لها' }}</p></div>
        <span class="meuc-admin-panel-total" aria-label="{{ $isEnglish ? 'Total formations' : 'عدد التشكيلات' }}">{{ $administrativeTotal }}</span>
    </div>
    <div class="meuc-department-search" data-department-search-box hidden>
        <i class="fas fa-search" aria-hidden="true"></i>
        <input type="search" data-department-search aria-label="{{ $isEnglish ? 'Search administrative departments' : 'البحث في الأقسام الإدارية' }}" placeholder="{{ $isEnglish ? 'Find a department, division or unit…' : 'ابحث عن قسم أو شعبة أو وحدة…' }}" autocomplete="off" aria-controls="administrative-menu-tree">
        <button type="button" data-department-search-clear aria-label="{{ $isEnglish ? 'Clear search' : 'مسح البحث' }}" hidden><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    </div>
    <ul id="administrative-menu-tree" class="meuc-admin-tree">
        @foreach($global_mng_departs as $depart)
            @include('front.layout.partials.administrative_nav_item', ['depart'=>$depart])
        @endforeach
    </ul>
    <p class="meuc-department-empty" data-department-empty hidden>{{ $isEnglish ? 'No matching department. Try another name.' : 'لا يوجد قسم مطابق. جرّب اسماً آخر.' }}</p>
    <div class="meuc-admin-panel-footer"><i class="fas fa-level-down-alt" aria-hidden="true"></i><span>{{ $isEnglish ? 'Expand a department to see its subdivisions' : 'افتح القسم لاستعراض التشكيلات التابعة له' }}</span><span data-department-search-count aria-live="polite"></span></div>
</div>
