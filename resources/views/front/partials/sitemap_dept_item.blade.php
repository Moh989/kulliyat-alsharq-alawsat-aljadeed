@php
    $deptTitle = $isAr ? $dept->depart_title : ($dept->depart_title_en ?: $dept->depart_title);
    $hasChildren = $dept->childrenRecursive && $dept->childrenRecursive->count() > 0;
    $colorClass = match($dept->depart_type ?? 'department') {
        'department' => 'clr-blue',
        'division' => 'clr-green',
        'unit' => 'clr-orange',
        default => 'clr-blue',
    };
@endphp

<li>
    <a href="{{ route('departs', $dept->id) }}" class="sm-child-link sm-dept-link {{ $colorClass }}">{{ $deptTitle }}</a>
    @if($hasChildren)
        <ul class="sm-children">
            @foreach($dept->childrenRecursive as $child)
                @include('front.partials.sitemap_dept_item', ['dept' => $child, 'isAr' => $isAr])
            @endforeach
        </ul>
    @endif
</li>
