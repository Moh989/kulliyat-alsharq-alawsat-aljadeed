@php
    $children = $depart->childrenRecursive;
    $title = $isEnglish ? ($depart->depart_title_en ?: $depart->depart_title) : $depart->depart_title;
    $icon = match($depart->depart_type) { 'division'=>'fa-layer-group', 'unit'=>'fa-cube', default=>'fa-landmark' };
@endphp
<li class="meuc-department-node" data-nav-department="{{ $depart->id }}" data-department-title="{{ $depart->depart_title.' '.$depart->depart_title_en }}">
    @if($children->isNotEmpty())
    <details class="meuc-department-branch">
        <summary class="meuc-department-row">
            <span class="meuc-department-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
            <span class="meuc-department-name">{{ $title }}<small>{{ $isEnglish ? 'Subdivisions' : 'التشكيلات التابعة' }}</small></span>
            <span class="meuc-department-count" aria-label="{{ $isEnglish ? 'Number of subdivisions' : 'عدد التشكيلات التابعة' }}">{{ $children->count() }}</span>
        </summary>
        <div class="meuc-department-children">
            <a class="meuc-department-overview" href="{{ route('departs',$depart->id) }}" @if(request()->is('departs/'.$depart->id)) aria-current="page" @endif><span>{{ $isEnglish ? 'Visit department page' : 'زيارة صفحة القسم' }}</span><i class="fas fa-arrow-left" aria-hidden="true"></i></a>
            <ul>@foreach($children as $child)@include('front.layout.partials.administrative_nav_item',['depart'=>$child])@endforeach</ul>
        </div>
    </details>
    @else
    <a class="meuc-department-row" href="{{ route('departs',$depart->id) }}" @if(request()->is('departs/'.$depart->id)) aria-current="page" @endif>
        <span class="meuc-department-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
        <span class="meuc-department-name">{{ $title }}</span>
        <i class="fas fa-arrow-left meuc-department-link-arrow" aria-hidden="true"></i>
    </a>
    @endif
</li>
