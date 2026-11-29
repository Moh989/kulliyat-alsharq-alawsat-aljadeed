@extends('admin.layout.app')

@section('heading', 'اضافة ملف جديد')

@section('button')
<a href="{{ route('admin_uploadCenter_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض جميع الملفات</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_uploadCenter_store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>عنوان الملف *</label>
                            <input type="text" class="form-control" name="file_title" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>وصف الملف *</label>
                            <textarea name="file_description" class="form-control snote" cols="30" rows="10"></textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label>رفع الملف *</label>
                            <div><input type="file" name="file_upload"></div>
                        </div>
                        <div class="form-group mb-3">
                            <label>تفعيل المشاركة؟ </label>
                            <select name="is_share" class="form-control">
                                <option value="1">تفعيل</option>
                                <option value="0">ايقاف</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>عرض في الصفحة الرئيسية؟ </label>
                            <small class="d-block text-muted">بعد تخصيص بطاقات الرئيسية، استخدم تبويب «الروابط المهمة» لاختيار الملف وإظهار رابطه.</small>
                            <select name="show_on_home" id="show_on_home" class="form-control">
                                <option value="1">تفعيل</option>
                                <option value="0" selected>ايقاف</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>العلامات</label>
                            <input type="text" class="form-control" name="tags" value="">
                        </div>
                        <div class="form-group mb-3">
                            <label>اختيار اللغة</label>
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
            <button type="submit" class="btn btn-primary">حفظ</button>
        </div>
    </form>
</div>
@endsection
