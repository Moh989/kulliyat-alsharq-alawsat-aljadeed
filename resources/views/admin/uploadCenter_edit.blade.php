@extends('admin.layout.app')

@section('heading', 'تعديل مركز الرفع')

@section('button')
<a href="{{ route('admin_uploadCenter_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض جميع مراكز الرفع</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_uploadCenter_update', $file->id) }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>عنوان الملف *</label>
                            <input type="text" class="form-control" name="file_title" value="{{ $file->file_title }}">
                        </div>
                        <div class="form-group mb-3">
                            <label>وصف الملف *</label>
                            <textarea name="file_description" class="form-control snote" cols="30" rows="10">{{ $file->file_description }}</textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label>رفع الملف </label>
                            <div><input type="file" name="file_upload"></div>
                            @if($file->file_upload)
                                <a href="{{ asset('uploads/' . $file->file_upload) }}" target="_blank">عرض الملف الحالي</a>
                            @endif
                        </div>
                        <div class="form-group mb-3">
                            <label>تفعيل المشاركة؟ </label>
                            <select name="is_share" class="form-control">
                                <option value="1" {{ $file->is_share == 1 ? 'selected' : '' }}>تفعيل</option>
                                <option value="0" {{ $file->is_share == 0 ? 'selected' : '' }}>ايقاف</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>عرض في الصفحة الرئيسية؟ </label>
                            <small class="d-block text-muted">بعد تخصيص بطاقات الرئيسية، استخدم تبويب «الروابط المهمة» لاختيار الملف وإظهار رابطه.</small>
                            <select name="show_on_home" id="show_on_home" class="form-control">
                                <option value="1" {{ $file->show_on_home == 1 ? 'selected' : '' }}>تفعيل</option>
                                <option value="0" {{ $file->show_on_home == 0 ? 'selected' : '' }}>ايقاف</option>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>العلامات</label>
                            <input type="text" class="form-control" name="tags" value="{{ $file->tags }}">
                        </div>
                        <div class="form-group mb-3">
                            <label>اختيار اللغة</label>
                            <select name="language_id" class="form-control">
                                @foreach($global_language_data as $row)
                                    <option value="{{ $row->id }}" {{ $file->language_id == $row->id ? 'selected' : '' }}>{{ $row->name }}</option>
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
