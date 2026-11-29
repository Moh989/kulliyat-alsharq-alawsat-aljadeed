@extends('admin.layout.app')
@section('heading','الإحصاءات السنوية')
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body"><h2 class="h5">{{ $editing?'تعديل سجل '.$editing->academic_year:'إضافة سجل عام وقسم' }}</h2><p>اترك القيمة غير المتوفرة فارغة. تعديل سجل لا يغيّر بقية الأعوام أو الأقسام.</p>
<form method="post" action="{{ $editing?route('admin_ministry_statistic_update',$editing):route('admin_ministry_statistic_save') }}">@csrf<div class="row">
<div class="col-12 col-md-4 mb-3"><label for="stat-year">العام الدراسي *</label><input class="form-control" id="stat-year" name="academic_year" dir="ltr" placeholder="2026-2027" required value="{{ old('academic_year',$editing?->academic_year) }}"></div>
<div class="col-12 col-md-4 mb-3"><label for="stat-depart">القسم *</label><select class="form-control" name="department_id" id="stat-depart"><option value="0">الكلية بالكامل</option>@foreach($departs as $depart)<option value="{{ $depart->id }}" @selected((string)old('department_id',$editing?->department_id)===(string)$depart->id)>{{ $depart->depart_title }}</option>@endforeach</select></div>
<div class="col-12 col-md-4 mb-3"><label for="stat-status">النشر</label><select class="form-control" name="status" id="stat-status"><option value="draft" @selected(old('status',$editing?->status)==='draft')>مسودة</option><option value="published" @selected(old('status',$editing?->status)==='published')>منشور</option></select></div>
@foreach($metrics as $metric=>$label)<div class="col-12 col-md-4 mb-3"><label for="stat-{{ $metric }}">{{ $label[0] }}</label><input class="form-control" name="{{ $metric }}" id="stat-{{ $metric }}" type="number" min="0" max="100000000" value="{{ old($metric,$editing?->$metric) }}"></div>@endforeach
<div class="col-12 mb-3"><label for="stat-source">رابط الإحصائية الرسمية *</label><input class="form-control" name="source_url" id="stat-source" type="url" dir="ltr" required value="{{ old('source_url',$editing?->source_url) }}"></div>
<div class="col-12 mb-3"><label for="stat-notes">ملاحظات المنهجية</label><textarea class="form-control" name="notes" id="stat-notes" rows="3">{{ old('notes',$editing?->notes) }}</textarea></div>
</div><div class="meuc-content-shortcuts"><button class="btn btn-primary">حفظ السجل</button>@if($editing)<a class="btn btn-light" href="{{ route('admin_ministry_statistics') }}">إضافة سجل جديد</a>@endif</div></form>
</div></div>
<div class="card"><div class="card-body"><h2 class="h5">سجلات الأعوام والأقسام</h2><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>العام</th><th>القسم</th>@foreach($metrics as $label)<th>{{ $label[0] }}</th>@endforeach<th>النشر</th><th>الإجراءات</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td><bdi>{{ $row->academic_year }}</bdi></td><td>{{ $row->department?->depart_title??'الكلية بالكامل' }}</td>@foreach($metrics as $metric=>$label)<td>{{ $row->$metric??'—' }}</td>@endforeach<td>{{ $row->status==='published'?'منشور':'مسودة' }}</td><td><div class="meuc-resource-actions"><a class="btn btn-sm btn-primary" href="{{ route('admin_ministry_statistic_edit',$row) }}">تعديل</a><a href="{{ $row->source_url }}" target="_blank" rel="noopener">المصدر</a>@if($row->status==='published')<form method="post" action="{{ route('admin_ministry_statistic_hide',$row) }}">@csrf<button class="btn btn-sm btn-outline-secondary">إخفاء</button></form>@endif</div></td></tr>
@empty<tr><td colspan="11">لا توجد إحصاءات سنوية منشورة أو مسودات بعد.</td></tr>@endforelse
</tbody></table></div></div></div>
@endsection
