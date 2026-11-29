@extends('admin.layout.app')

@section('heading', 'الطلبة الخريجون')

@section('button')
<div>
    <a href="{{ route('admin_graduate_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> إضافة خريج</a>
    <a href="{{ route('admin_graduate_import_form') }}" class="btn btn-success"><i class="fas fa-file-excel"></i> استيراد من اكسل</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

                    {{-- Search & Filter --}}
                    <form action="{{ route('admin_graduate_show') }}" method="GET" class="mb-4">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">بحث بالاسم</label>
                                <input type="text" class="form-control" name="search" value="{{ request('search') }}" placeholder="اسم الخريج...">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">القسم</label>
                                <select class="form-control" name="grad_depart">
                                    <option value="">الكل</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept }}" {{ request('grad_depart') == $dept ? 'selected' : '' }}>{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">سنة التخرج</label>
                                <select class="form-control" name="accept_year">
                                    <option value="">الكل</option>
                                    @foreach($years as $year)
                                        <option value="{{ $year }}" {{ request('accept_year') == $year ? 'selected' : '' }}>{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">نوع الدراسة</label>
                                <select class="form-control" name="study_type">
                                    <option value="">الكل</option>
                                    @foreach($study_types as $type)
                                        <option value="{{ $type }}" {{ request('study_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> بحث</button>
                            </div>
                            <div class="col-md-1">
                                <a href="{{ route('admin_graduate_show') }}" class="btn btn-secondary w-100" title="إعادة تعيين"><i class="fas fa-redo"></i></a>
                            </div>
                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">إجمالي الخريجين: <strong>{{ $graduates->total() }}</strong></span>
                        <a href="{{ route('admin_graduate_delete_all') }}" class="btn btn-danger btn-sm" onClick="return confirm('هل أنت متأكد من حذف جميع الخريجين؟ لا يمكن التراجع عن هذا الإجراء!');">
                            <i class="fas fa-trash"></i> حذف الكل
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="graduatesTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">ت</th>
                                    <th>اسم الخريج</th>
                                    <th>القسم</th>
                                    <th>نوع الدراسة</th>
                                    <th>الدور</th>
                                    <th>سنة التخرج</th>
                                    <th style="width:160px;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($graduates as $row)
                                <tr>
                                    <td>{{ ($graduates->currentPage() - 1) * $graduates->perPage() + $loop->iteration }}</td>
                                    <td>{{ $row->grad_name }}</td>
                                    <td>{{ $row->grad_depart }}</td>
                                    <td>{{ $row->study_type }}</td>
                                    <td>{{ $row->trial }}</td>
                                    <td><span class="badge bg-info text-white">{{ $row->accept_year }}</span></td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_graduate_edit', $row->grad_id) }}" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i></a>
                                        <a href="{{ route('admin_graduate_delete', $row->grad_id) }}" class="btn btn-danger btn-sm" onClick="return confirm('هل أنت متأكد من الحذف؟');"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-3">
                        {!! $graduates->links() !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
