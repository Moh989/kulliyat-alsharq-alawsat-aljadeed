@extends('admin.layout.app')

@section('heading', 'ادارة الملفات')

@section('button')
<a href="{{ route('admin_uploadCenter_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة ملف</a>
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
                                    <th>عنوان الملف</th>
                                    <th>الوصف</th>
                                    <th>رابط الملف</th>
                                    <th>اللغة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($files as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->file_title }}</td>
                                    <td>{{ $row->file_description }}</td>
                                    <td class="pt_10 pb_10">
                                        <div class="d-flex flex-row align-items-center">
                                            <a href="{{ asset('uploads/'.$row->file_upload) }}" class="btn btn-sm btn-link m-1">{{ asset('uploads/'.$row->file_upload) }}</a>
                                        </div>
                                    </td>
                                    <td>{{ $row->rLanguage->name }}</td>
                                    <td class="pt_10 pb_10">
                                        <div class="d-flex flex-row align-items-center">
                                            <a href="{{ route('admin_uploadCenter_edit',$row->id) }}" class="btn btn-sm btn-primary m-1">تعديل</a>
                                            <a href="{{ route('admin_uploadCenter_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف؟');">حذف</a>
                                        </div>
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
