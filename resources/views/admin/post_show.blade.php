@extends('admin.layout.app')

@section('heading', 'نشر الاخبار')

@section('button')
<a href="{{ route('admin_post_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة خبر</a>
@endsection

@section('main_content')
@include('admin.editorial.navigation')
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
                                    <th>الصورة المصغرة</th>
                                    <th>عنوان الخبر</th>
                                    @if (Auth::guard('admin')->user()->user_type == 'admin')
                                        <th style="min-width:100px" >الصنف</th>
                                    @endif
                                    {{-- <th>المحرر</th> --}}
                                    <th>المدير</th>
                                    <th>اللغة</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($posts as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <img src="{{ asset('uploads/'.$row->post_photo) }}" alt="" style="width:100px;">
                                    </td>
                                    <td>{{ $row->post_title }}</td>
                                    @if (Auth::guard('admin')->user()->user_type == 'admin')
                                        <td>{{ $row->rSubCategory->rCategory->category_name ?? '' }} -> {{ $row->rSubCategory->sub_category_name ?? ''}}</td>
                                    @endif  
                                    {{-- <td>
                                        @if($row->author_id != 0)
                                        {{ \App\Models\Author::where('id',$row->author_id)->first()->name }}
                                        @endif
                                    </td> --}}
                                    <td>
                                        @if($row->admin_id != 0)
                                        {{ $row->rAdmin->name ?? ''}}
                                        @endif
                                    </td>
                                    <td>{{ $row->rLanguage->name ?? 'لغة غير متاحة' }}</td>
                                    <td class="pt_10 pb_10">
<div class="meuc-content-shortcuts">
@if(!\App\Support\Editorial::publisher())<a class="btn btn-sm btn-primary" href="{{ route('admin_post_edit',$row->id) }}">تعديل</a>@endif
<a class="btn btn-sm btn-outline-primary" href="{{ route('admin_editorial_request_create',['post',$row->id]) }}">طلب تعديل</a>
@if(\App\Support\Editorial::reviewer())<a class="btn btn-sm btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>'post','entity_id'=>$row->id]) }}">عرض التعديلات</a>@endif
@if(auth('admin')->user()->user_type==='admin')<a class="btn btn-sm btn-danger" href="{{ route('admin_post_delete',$row->id) }}" onclick="return confirm('هل تريد حذف المنشور؟ يبقى سجله محفوظاً.')">حذف</a>@endif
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