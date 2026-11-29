@extends('admin.layout.app')

@section('heading', 'التصنيفات الفرعية')

@section('button')
<a href="{{ route('admin_sub_category_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> اضافة تصنيف فرعي</a>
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
                                    <th>اسم التصنيف الفرعي</th>
                                    <th>اسم التصنيف الفرعي باللغة الانكليزية</th>
                                    {{-- <th>اسم التصنيف الرئيسي</th> --}}
                                    <th>عرض في ال Navbar؟ </th>
                                    <th>عرض في الصفحة الرئيسية؟ </th>
                                    <th>القسم في الرئيسية</th>
                                    <th>الترتيب</th>
                                    {{-- <th>اللغة</th> --}}
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sub_categories as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->sub_category_name }}</td>
                                    <td>{{ $row->sub_category_name_en }}</td>
                                    {{-- <td>
                                        {{ $row->rCategory->category_name }}
                                    </td> --}}
                                    <td>{{ $row->show_on_menu == "Show" ? 'عرض' : 'اخفاء' }}</td>
                                    <td>{{ $row->show_on_home == "Show" ? 'عرض' : 'اخفاء' }}</td>
                                    <td>{{ $row->home_section === 'announcements' ? 'الإعلانات' : 'آخر الأخبار' }}</td>
                                    <td>{{ $row->sub_category_order }}</td>
                                    {{-- <td>{{ $row->rLanguage->name }}</td> --}}
                                    <td class="pt_10 pb_10">
                                        <div class="d-flex flex-row align-items-center ">
                                            <a href="{{ route('admin_sub_category_edit',$row->id) }}" class="btn btn-sm btn-primary m-1">تعديل</a>
                                            <a href="{{ route('admin_sub_category_delete',$row->id) }}" class="btn btn-sm btn-danger" onClick="return confirm('هل انت متأكد انك تريد الحذف?');">حذف</a>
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
