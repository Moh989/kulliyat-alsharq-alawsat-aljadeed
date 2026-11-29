@extends('admin.layout.app')

@section('heading', 'الطلبة الأوائل')

@section('button')
<div>
    <a href="{{ route('admin_top_student_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> إضافة طالب</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

                    {{-- Filter by academic year --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold">تصفية حسب العام الدراسي:</label>
                        <select id="yearFilter" class="form-control" style="width: 250px; display: inline-block;">
                            <option value="">الكل</option>
                            @foreach($academic_years as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered" id="example1">
                            <thead>
                                <tr>
                                    <th>ت</th>
                                    <th>الصورة</th>
                                    <th>اسم الطالب</th>
                                    <th>القسم</th>
                                    <th>العام الدراسي</th>
                                    <th>الترتيب</th>
                                    <th>المعدل</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $row)
                                <tr data-year="{{ $row->academic_year }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        @if($row->photo)
                                            <img src="{{ asset('uploads/top_students/'.$row->photo) }}" alt="" style="width:60px; height:60px; object-fit:cover; border-radius:50%;">
                                        @else
                                            <span class="text-muted"><i class="fas fa-user-circle" style="font-size:40px;"></i></span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $row->student_name }}
                                        @if($row->student_name_en)
                                            <br><small class="text-muted">{{ $row->student_name_en }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $row->department ?? ($row->rDepart ? $row->rDepart->depart_title : '-') }}
                                    </td>
                                    <td><span class="badge bg-info text-white">{{ $row->academic_year ?: 'غير موثق' }}</span></td>
                                    <td><span class="badge bg-warning text-dark">{{ (int) $row->rank > 0 ? $row->rank : 'غير موثق' }}</span></td>
                                    <td>{{ $row->gpa ? number_format($row->gpa, 2) : '-' }}</td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_top_student_edit', $row->id) }}" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> تعديل</a>
                                        <a href="{{ route('admin_top_student_delete', $row->id) }}" class="btn btn-danger btn-sm" onClick="return confirm('هل أنت متأكد من الحذف؟');"><i class="fas fa-trash"></i> حذف</a>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    var yearFilter = document.getElementById('yearFilter');
    if (yearFilter) {
        yearFilter.addEventListener('change', function() {
            var selectedYear = this.value;
            var rows = document.querySelectorAll('#example1 tbody tr');
            rows.forEach(function(row) {
                if (!selectedYear || row.getAttribute('data-year') === selectedYear) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>
@endsection
