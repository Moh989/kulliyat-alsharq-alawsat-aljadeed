@extends('admin.layout.app')

@section('heading', 'اضافة تصنيف رئيسي')

@section('button')
<a href="{{ route('admin_category_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض كافة التصنيفات الرئيسية</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_category_store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>اسم التصنيف الرئيسي *</label>
                            <input type="text" class="form-control" name="category_name" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>عرض في Navbar؟ </label>
                            <select name="show_on_menu" class="form-control">
                                <option value="Show">عرض</option>
                                <option value="Hide">اخفاء</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>الترتيب *</label>
                            <input type="text" class="form-control" name="category_order" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>اللغة</label>
                            <select name="language_id" class="form-control">
                                @foreach($global_language_data as $row)
                                <option value="{{ $row->id }}">{{ $row->name }}</option>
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