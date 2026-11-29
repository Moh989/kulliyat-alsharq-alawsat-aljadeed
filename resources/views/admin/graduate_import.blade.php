@extends('admin.layout.app')

@section('heading', 'استيراد الخريجين من ملف اكسل')

@section('button')
<div>
    <a href="{{ route('admin_graduate_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض الخريجين</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin_graduate_import') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label class="form-label fw-bold">اختر ملف الاكسل *</label>
                            <input type="file" class="form-control" name="excel_file" accept=".xlsx,.xls,.csv" required>
                            @error('excel_file') <span class="text-danger">{{ $message }}</span> @enderror
                            <small class="text-muted">الصيغ المدعومة: xlsx, xls, csv - الحد الأقصى 10MB</small>
                        </div>
                        <div class="mb-4">
                            <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-file-import"></i> استيراد البيانات</button>
                            <a href="{{ route('admin_graduate_download_template') }}" class="btn btn-info btn-lg"><i class="fas fa-download"></i> تحميل القالب</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-info-circle"></i> تعليمات الاستيراد</h4>
                </div>
                <div class="card-body">
                    <p>يجب أن يحتوي ملف الاكسل على الأعمدة التالية في الصف الأول (العناوين):</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>اسم العمود</th>
                                    <th>الوصف</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td><code>الاسم</code> أو <code>grad_name</code></td><td>اسم الخريج (مطلوب)</td></tr>
                                <tr><td><code>القسم</code> أو <code>grad_depart</code></td><td>القسم</td></tr>
                                <tr><td><code>نوع الدراسة</code> أو <code>study_type</code></td><td>صباحي / مسائي</td></tr>
                                <tr><td><code>الدور</code> أو <code>trial</code></td><td>الأول / الثاني</td></tr>
                                <tr><td><code>سنة التخرج</code> أو <code>accept_year</code></td><td>سنة التخرج</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>ملاحظة:</strong> الصف الأول في الملف يجب أن يحتوي على عناوين الأعمدة. البيانات تبدأ من الصف الثاني.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
