@extends('admin.layout.app')

@section('heading', 'مكتبة الفيديو')

@section('button')
<a href="{{ route('admin_video_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة فيديو</a>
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
                                    <th>الفيديو</th>
                                    <th>العنوان</th>
                                    <th>اللغة</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($videos as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <a target="_blank" href="https://www.youtube.com/watch?v={{$row->video_id}}" >
                                            <img src="https://img.youtube.com/vi/{{ $row->video_id }}/hqdefault.jpg" alt="" width="180" height="130" >
                                        </a>
                                       
                                        
                                    </td>
                                    <td>{{ $row->caption }}</td>
                                    <td>{{ $row->rLanguage->name }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_video_edit',$row->id) }}" class="btn btn-sm btn-primary">تعديل</a>
                                        <a href="{{ route('admin_video_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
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