@extends('admin.layout.app')

@section('heading', 'التصنيفات الرئيسية')

@section('button')
<a href="{{ route('admin_category_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة تصنيف رئيسي</a>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="example1">
                            <thead>
                                <tr>
                                    <th>Id</th>
                                    <th>اسم التصنيف</th>
                                    <th>عرض في Navbar</th>
                                    <th>الترتيب</th>
                                    <th>اللغة</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($categories as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->category_name }}</td>
                                    <td>{{ $row->show_on_menu }}</td>
                                    <td>{{ $row->category_order }}</td>
                                    <td>{{ $row->rLanguage->name }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_category_edit',$row->id) }}" class="btn btn-sm btn-primary">تعديل</a>
                                        <a href="{{ route('admin_category_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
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
</div>
@endsection