@extends('admin.layout.app')

@section('heading', 'تعديل بيانات الخريج')

@section('button')
<div>
    <a href="{{ route('admin_graduate_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض الخريجين</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin_graduate_update', $graduate->grad_id) }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label">اسم الخريج *</label>
                                    <input type="text" class="form-control" name="grad_name" value="{{ $graduate->grad_name }}" required>
                                    @error('grad_name') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label">القسم</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="grad_depart" value="{{ $graduate->grad_depart }}" placeholder="اكتب اسم القسم أو اختر" list="departList">
                                        <datalist id="departList">
                                            @foreach($departments as $dept)
                                                <option value="{{ $dept }}">
                                            @endforeach
                                        </datalist>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-4">
                                    <label class="form-label">نوع الدراسة</label>
                                    <select class="form-control" name="study_type">
                                        <option value="">-- اختر --</option>
                                        <option value="صباحي" {{ $graduate->study_type == 'صباحي' ? 'selected' : '' }}>صباحي</option>
                                        <option value="مسائي" {{ $graduate->study_type == 'مسائي' ? 'selected' : '' }}>مسائي</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-4">
                                    <label class="form-label">الدور</label>
                                    <select class="form-control" name="trial">
                                        <option value="">-- اختر --</option>
                                        <option value="الأول" {{ $graduate->trial == 'الأول' ? 'selected' : '' }}>الأول</option>
                                        <option value="الثاني" {{ $graduate->trial == 'الثاني' ? 'selected' : '' }}>الثاني</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-4">
                                    <label class="form-label">المعدل</label>
                                    <input type="number" class="form-control" name="aveg" value="{{ $graduate->aveg }}" step="0.01" min="0" max="100">
                                    @error('aveg') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-4">
                                    <label class="form-label">سنة التخرج</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="accept_year" value="{{ $graduate->accept_year }}" placeholder="مثال: 2023/2022" list="yearsList">
                                        <datalist id="yearsList">
                                            @foreach($years as $year)
                                                <option value="{{ $year }}">
                                            @endforeach
                                        </datalist>
                                    </div>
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
