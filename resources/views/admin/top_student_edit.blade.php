@extends('admin.layout.app')

@section('heading', 'تعديل بيانات الطالب')

@section('button')
<div>
    <a href="{{ route('admin_top_student_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض الطلبة الأوائل</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <p class="text-muted">اترك العام والترتيب فارغين إذا لم يذكرهما المصدر. لا يؤخذ ترتيب الطالب من تسلسل الصور.</p>
                        <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin_top_student_update', $student->id) }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-4">
                                    <label class="form-label">اسم الطالب (عربي) *</label>
                                    <input type="text" class="form-control" name="student_name" value="{{ $student->student_name }}" required>
                                    @error('student_name') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">اسم الطالب (انجليزي)</label>
                                    <input type="text" class="form-control" name="student_name_en" value="{{ $student->student_name_en }}" dir="ltr">
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label class="form-label">العام الدراسي (إن كان موثقاً)</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" name="academic_year" value="{{ $student->academic_year }}" placeholder="مثال: 2025-2026" list="yearsList">
                                                <datalist id="yearsList">
                                                    @foreach($academic_years as $year)
                                                        <option value="{{ $year }}">
                                                    @endforeach
                                                </datalist>
                                            </div>
                                            @error('academic_year') <span class="text-danger">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-4">
                                            <label class="form-label">الترتيب (إن كان موثقاً)</label>
                                            <input type="number" class="form-control" name="rank" value="{{ (int) $student->rank > 0 ? $student->rank : '' }}" min="1">
                                            @error('rank') <span class="text-danger">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-4">
                                            <label class="form-label">المعدل</label>
                                            <input type="number" class="form-control" name="gpa" value="{{ $student->gpa }}" step="0.01" min="0" max="100">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label class="form-label">القسم (عربي)</label>
                                            <input type="text" class="form-control" name="department" value="{{ $student->department }}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label class="form-label">القسم (انجليزي)</label>
                                            <input type="text" class="form-control" name="department_en" value="{{ $student->department_en }}" dir="ltr">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">أو اختر من الأقسام الموجودة</label>
                                    <select name="depart_id" class="form-control">
                                        <option value="">-- بدون ربط --</option>
                                        @foreach($departs as $dept)
                                            <option value="{{ $dept->id }}" {{ $student->depart_id == $dept->id ? 'selected' : '' }}>{{ $dept->depart_title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">ملاحظات</label>
                                    <textarea name="notes" class="form-control h_100" rows="3">{{ $student->notes }}</textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                @if($student->photo)
                                    <div class="mb-4">
                                        <label class="form-label">الصورة الحالية</label>
                                        <div>
                                            <img src="{{ asset('uploads/top_students/'.$student->photo) }}" alt="" style="width:200px; border-radius:8px;">
                                        </div>
                                    </div>
                                @endif
                                <div class="mb-4">
                                    <label class="form-label">{{ $student->photo ? 'تغيير الصورة' : 'صورة الطالب' }}</label>
                                    <div><input type="file" name="photo" accept="image/*"></div>
                                    @error('photo') <span class="text-danger">{{ $message }}</span> @enderror
                                    <small class="text-muted">JPG, PNG, GIF - الحد الأقصى 5MB</small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> تحديث</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
