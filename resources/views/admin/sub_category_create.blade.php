@extends('admin.layout.app')

@section('heading', 'اضافة تصنيف فرعي')

@section('button')
<a href="{{ route('admin_sub_category_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض كافة التصنيفات الفرعية</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_sub_category_store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-12 col-lg-7">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>اسم التصنيف الفرعي *</label>
                            <input type="text" class="form-control" name="sub_category_name" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>اسم التصنيف الفرعي باللغة الانكليزية *</label>
                            <input type="text" class="form-control" name="sub_category_name_en" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>عرض في Navbar؟ </label>
                            <select name="show_on_menu" class="form-control">
                                <option value="Hide">اخفاء</option>
                                <option value="Show">عرض</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>عرض في الصفحة االرئيسية؟ </label>
                            <select name="show_on_home" class="form-control">
                                <option value="Show">عرض</option>
                                <option value="Hide">اخفاء</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>الترتيب *</label>
                            <input type="text" class="form-control" name="sub_category_order" value="">
                        </div>
                        @include('admin.sub-category-home-section')
                        <div class="form-group mb-3">
                            <label for="category-parent">التصنيف الرئيسي *</label>
                            <select id="category-parent" name="category_id" class="form-control" required>
                                @foreach($categories as $row)
                                    <option value="{{ $row->id }}" @selected(old('category_id') == $row->id)>{{ $row->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label for="category-language">اللغة *</label>
                            <select id="category-language" name="language_id" class="form-control" required>
                                @foreach($global_language_data as $row)
                                    <option value="{{ $row->id }}" @selected(old('language_id', $global_language_data->firstWhere('is_default', 'Yes')->id) == $row->id)>{{ $row->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">اضافة</button>
        </div>
    </form>
</div>
@endsection
