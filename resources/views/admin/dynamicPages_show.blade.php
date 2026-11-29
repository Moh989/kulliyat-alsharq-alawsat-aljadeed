@extends('admin.layout.app')

@section('heading', 'ادارة الصفحات الديناميكية')

@section('button')
@if(\App\Support\Editorial::reviewer())<a class="btn btn-outline-primary" href="{{ route('admin_dynamicPages_links') }}">ترتيب روابط الصفحات</a>@endif
<a href="{{ route('admin_dynamicPages_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة صفحة</a>
@endsection

@section('main_content')
<div class="section-body">
    <div class="card"><div class="card-body">
        <form method="get" action="{{ route('admin_dynamicPages_show') }}" data-page-placement data-placement-filter>
            <div class="row align-items-end">
                <div class="col-12 col-md-4 mb-3"><label for="filter-page-location">موقع الصفحة</label><select class="form-control" id="filter-page-location" name="page_location" data-placement-location><option value="">كل المواقع</option>
                    @foreach($locations as $key => $label)<option value="{{ $key }}" @selected(request('page_location') === $key)>{{ $label }}</option>@endforeach
                </select></div>
                <div class="col-12 col-md-4 mb-3" data-placement-department><label for="filter-page-department">القسم</label><select class="form-control" id="filter-page-department" name="depart_id" data-placement-select><option value="">كل الأقسام</option>
                    @foreach($departments as $department)<option value="{{ $department->id }}" data-category="{{ $department->depart_category }}" @selected((string) request('depart_id') === (string) $department->id)>{{ $department->depart_title }}</option>@endforeach
                </select></div>
                <div class="col-12 col-md-4 mb-3"><button class="btn btn-primary">تصفية</button> <a class="btn btn-outline-primary" href="{{ route('admin_dynamicPages_show') }}">إعادة ضبط</a></div>
            </div>
        </form>
    </div></div>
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
                                    <th>عنوان الصفحة</th>
                                    <th>موقع الصفحة</th>
                                    <th>القسم التابع له</th>
                                    <th>ظهور الرابط</th>
                                    <th>المدير</th>
                                    <th>رابط الصفحة</th>
                                    <th>اللغة</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($posts as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <img src="{{ asset('uploads/'.($row->page_photo ?: 'default.png')) }}" alt="" style="width:100px;">
                                    </td>
                                    <td>{{ $row->page_title }}@if($row->page_title_en)<small class="d-block text-muted mt-1" dir="ltr">{{ $row->page_title_en }}</small>@endif</td>
                                    <td>{{ $row->location_label }}</td>
                                    <td>{{ (int) $row->depart_id === 0 ? 'بدون قسم' : ($row->rDepart->depart_title ?? 'قسم غير متاح') }}</td>
                                    <td>{{ $row->show_on_home == 1 ? 'ظاهر' : 'مخفي' }}</td>
                                    <td>
                                        @if($row->admin_id != 0)
                                        {{ $row->rAdmin->name ?? ''}}
                                        @endif
                                    </td>
                                    {{-- href="{{ route('page_detail',$single_link->id) }} --}}
                                    <td class="pt_10 pb_10">
                                        <div class="d-flex flex-row align-items-center ">
                                            <a href="{{ route('page_detail',$row->id) }}" class="btn btn-sm btn-link m-1">{{ route('page_detail',$row->id) }}</a>
                                        </div>
                                        
                                    </td>
                                    <td>{{ ($row->page_title_en || $row->page_detail_en) ? 'العربية والإنكليزية' : ($row->rLanguage->name ?? 'لغة غير متاحة') }}</td>
                                    <td class="pt_10 pb_10">
                                        <div class="d-flex flex-row align-items-center ">
                                            @if(!\App\Support\Editorial::publisher())
                                            <a href="{{ route('admin_dynamicPages_edit',$row->id) }}" class="btn btn-sm btn-primary m-1">تعديل</a>
                                            @if(auth('admin')->user()->user_type === 'admin' || (int) $row->admin_id === (int) auth('admin')->id())
                                            <a href="{{ route('admin_dynamicPages_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
                                            @endif
                                            @endif
                                            <a class="btn btn-sm btn-outline-primary m-1" href="{{ route('admin_editorial_request_create',['page',$row->id]) }}">طلب تعديل</a>
                                            @if(\App\Support\Editorial::reviewer())<a class="btn btn-sm btn-outline-primary m-1" href="{{ route('admin_editorial_revisions',['type'=>'page','entity_id'=>$row->id]) }}">عرض التعديلات</a>@endif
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
<script src="{{ asset('meuc-design/page-placement.js') }}?v=20261126" defer></script>
@endsection
