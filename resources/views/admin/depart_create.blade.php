@extends('admin.layout.app')

@section('heading', 'اضافة قسم')

@section('button')
<a href="{{ route('admin_depart_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض كافة الاقسام</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_depart_store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label> اسم القسم باللغة العربية *</label>
                            <input type="text" class="form-control" name="depart_title" value="{{ old('depart_title') }}">
                        </div>

                        <div class="form-group mb-3">
                            <label>اسم القسم باللغة الانكليزية*</label>
                            <input type="text" class="form-control" name="depart_title_en" value="{{ old('depart_title_en') }}">
                        </div>

                        <div class="form-group mb-3">
                            <label>نوع القسم *</label>
                            <select name="depart_type" id="depart_type" class="form-control">
                                <option value="">-- اختر النوع --</option>
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}" {{ old('depart_type') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label>التصنيف *</label>
                            <select name="depart_category" id="depart_category" class="form-control">
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" {{ old('depart_category') == $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3" id="parent_group" style="display: none;">
                            <label for="parent_id">التشكيل الرئيسي (تابع لـ)</label>
                            <select name="parent_id" id="parent_id" class="form-control">
                                <option value="">-- بدون (قسم رئيسي) --</option>
                            </select>
                            <small class="form-text text-muted">يمكن إضافة قسم داخل قسم، أو شعبة ووحدة ضمن التشكيل المناسب.</small>
                            @error('parent_id')<div class="text-danger" role="alert">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group mb-3">
                            <label>رسالة القسم</label>
                            <textarea name="page_mission" class="form-control snote" cols="30" rows="10">{{ old('page_mission') }}</textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label>رسالة القسم English</label>
                            <textarea name="page_mission_en" class="form-control snote_en" cols="30" rows="10">{{ old('page_mission_en') }}</textarea>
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

@include('admin.partials.department-parent-options')
@endsection