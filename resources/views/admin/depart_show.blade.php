@extends('admin.layout.app')

@section('heading', 'ادارة الاقسام')

@section('button')
<a href="{{ route('admin_depart_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة قسم</a>
@endsection

@section('main_content')
@if(auth('admin')->user()->user_type==='admin')<div class="meuc-content-shortcuts mb-3"><a class="btn btn-outline-primary" href="{{ route('admin_department_sliders') }}">إدارة سلايدرات الأقسام</a></div>@endif
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="example1">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم القسم باللغة العربية</th>
                                    <th>اسم القسم باللغة الانكليزية</th>
                                    <th>النوع</th>
                                    <th>التصنيف</th>
                                    <th>تابع لـ</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allDeparts as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if($row->depart_type == 'division')
                                            <span class="mr-2">├──</span>
                                        @elseif($row->depart_type == 'unit')
                                            <span class="mr-2">│&nbsp;&nbsp;├──</span>
                                        @endif
                                        {{ $row->depart_title }}
                                    </td>
                                    <td>{{ $row->depart_title_en }}</td>
                                    <td>
                                        @if($row->depart_type == 'department')
                                            <span class="badge badge-primary">قسم</span>
                                        @elseif($row->depart_type == 'division')
                                            <span class="badge badge-success">شعبة</span>
                                        @elseif($row->depart_type == 'unit')
                                            <span class="badge badge-info">وحدة</span>
                                        @else
                                            {{ $row->depart_type }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($row->depart_category == 'educational')
                                            <span class="badge badge-warning">اكاديمي</span>
                                        @elseif($row->depart_category == 'administration')
                                            <span class="badge badge-secondary">اداري</span>
                                        @else
                                            ---
                                        @endif
                                    </td>
                                    <td>{{ $row->parent ? $row->parent->depart_title : '---' }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_depart_edit',$row->id) }}" class="btn btn-sm btn-primary">تعديل</a>
                                        <a href="{{ route('admin_depart_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف? سيتم حذف جميع الأقسام الفرعية التابعة.');">حذف</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- عرض الهيكل التنظيمي --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4>الهيكل التنظيمي</h4>
                </div>
                <div class="card-body">
                    @foreach($departs as $depart)
                        @include('admin.partials.depart_tree', ['depart' => $depart, 'level' => 0])
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection