@extends('admin.layout.app')

@section('heading', 'مكتبة الصور')

@section('button')
<div class="d-flex">
    <form action="{{ route('admin_photo_compress_all') }}" method="POST" class="me-2">
        @csrf
        <button type="submit" class="btn btn-warning" onclick="return confirm('هل أنت متأكد من ضغط جميع الصور؟');">
            <i class="fas fa-compress"></i> ضغط جميع الصور
        </button>
    </form>
    <a href="{{ route('admin_photo_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة صورة</a>
</div>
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
                                    <th>الصورة</th>
                                    <th>العنوان</th>
                                    <th>الألبوم</th>
                                    <th>اللغة</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($photos as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <img src="{{ asset('uploads/'.$row->photo) }}" alt="" style="width:100px;">
                                    </td>
                                    <td>{{ $row->caption }}</td>
                                    <td>{{ $row->album ? $row->album->name : 'بدون ألبوم' }}</td>
                                    <td>{{ $row->rLanguage->name }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_photo_edit',$row->id) }}" class="btn btn-sm btn-primary">تعديل</a>
                                        <a href="{{ route('admin_photo_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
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