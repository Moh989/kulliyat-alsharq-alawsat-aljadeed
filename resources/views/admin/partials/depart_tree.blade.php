<div style="margin-right: {{ $level * 30 }}px; padding: 8px; margin-bottom: 5px; border-right: 3px solid {{ $depart->depart_type == 'department' ? '#6777ef' : ($depart->depart_type == 'division' ? '#63ed7a' : '#3abaf4') }}; background: #f9f9f9; border-radius: 4px;">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            @if($depart->depart_type == 'department')
                <i class="fas fa-building text-primary"></i>
            @elseif($depart->depart_type == 'division')
                <i class="fas fa-sitemap text-success"></i>
            @elseif($depart->depart_type == 'unit')
                <i class="fas fa-cube text-info"></i>
            @endif
            <strong>{{ $depart->depart_title }}</strong>
            @if($depart->depart_type == 'department')
                <span class="badge badge-primary">قسم</span>
            @elseif($depart->depart_type == 'division')
                <span class="badge badge-success">شعبة</span>
            @elseif($depart->depart_type == 'unit')
                <span class="badge badge-info">وحدة</span>
            @endif
        </div>
        <div>
            <a href="{{ route('admin_depart_edit', $depart->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
        </div>
    </div>
</div>

@if($depart->childrenRecursive && $depart->childrenRecursive->count() > 0)
    @foreach($depart->childrenRecursive as $child)
        @include('admin.partials.depart_tree', ['depart' => $child, 'level' => $level + 1])
    @endforeach
@endif
