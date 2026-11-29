@extends('admin.layout.app')

@section('heading', 'المستخدمين')

@section('button')
<a href="{{ route('admin_user_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة</a>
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
                                    <th>الاسم</th>
                                    <th>البريد الالكتروني</th>
                                    <th>نوع المستخدم</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if($row->photo == NULL)
                                        <img src="{{ asset('uploads/default.png') }}" alt="" style="width:100px;">
                                        @else
                                        <img src="{{ asset('uploads/'.$row->photo) }}" alt="" style="width:100px;">
                                        @endif
                                        
                                    </td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->email }}</td>
                                    <td>
{{ \App\Support\Editorial::ROLES[$row->user_type] ?? $row->user_type }}{{ $row->depart_id ? ' / '.($row->rDepart?->depart_title ?? 'قسم غير متاح') : '' }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_user_edit',$row->id) }}" class="btn btn-primary">تعديل</a>
                                        <a href="{{ route('admin_user_delete',$row->id) }}" class="btn btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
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