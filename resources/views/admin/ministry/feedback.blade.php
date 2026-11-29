@extends('admin.layout.app')
@section('heading','متابعة المراسلات والاستبيانات')
@section('main_content')
@include('admin.content.navigation')
@php
$kindLabels=['contact'=>'تواصل الكلية','alumni'=>'خريج','employer'=>'صاحب عمل'];$statuses=['new'=>'جديد','in_progress'=>'قيد المتابعة','resolved'=>'تمت المعالجة'];
$answerLabels=['organization'=>'جهة العمل','department_id'=>'القسم','graduation_year'=>'سنة التخرج','employment'=>'الحالة المهنية','communication'=>'التواصل','teamwork'=>'العمل الجماعي','reliability'=>'الالتزام والمسؤولية','problem_solving'=>'حل المشكلات','digital_skills'=>'المهارات الرقمية','academic_skills'=>'المعرفة العلمية التخصصية','practical_skills'=>'المهارات العملية التخصصية'];
$employment=['employed'=>'موظف','self_employed'=>'عمل حر','seeking_work'=>'باحث عن عمل','studying'=>'مستمر بالدراسة','other'=>'أخرى'];
@endphp
<div class="card"><div class="card-body"><p>المراسلات خاصة بالإدارة. حفظ الحالة والملاحظات هنا لا يرسل رسالة خارجية.</p><form method="get" class="row">
<div class="col-12 col-md-4 mb-3"><label for="feedback-q">رقم المتابعة</label><input class="form-control" id="feedback-q" name="q" dir="ltr" maxlength="36" value="{{ is_string(request('q'))?request('q'):'' }}"></div>
<div class="col-12 col-md-3 mb-3"><label for="feedback-kind">النوع</label><select class="form-control" id="feedback-kind" name="kind"><option value="">كل الأنواع</option>@foreach($kindLabels as $value=>$label)<option value="{{ $value }}" @selected(request('kind')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-12 col-md-3 mb-3"><label for="feedback-status">الحالة</label><select class="form-control" id="feedback-status" name="status"><option value="">كل الحالات</option>@foreach($statuses+['overdue'=>'متأخر عن موعد المتابعة'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select></div><div class="col-12 col-md-2 mb-3 d-flex align-items-end"><button class="btn btn-primary">عرض</button></div></form>
</div></div>
@foreach($items as $item)<details class="card"><summary class="card-header">{{ $kindLabels[$item->kind]??$item->kind }} — {{ $item->name }} — {{ $statuses[$item->status]??$item->status }} @if(!in_array($item->status,['resolved','closed'])&&$item->due_at->isPast())<span class="badge bg-danger">متأخر</span>@endif</summary><div class="card-body">
<p><strong>رقم المتابعة:</strong> <bdi>{{ $item->reference }}</bdi></p><p><strong>البريد:</strong> <bdi>{{ $item->email }}</bdi> <strong>الهاتف:</strong> <bdi>{{ $item->phone }}</bdi></p><blockquote class="meuc-feedback-message">{{ $item->message }}</blockquote>
<dl class="meuc-feedback-answers">@foreach($item->answers??[] as $key=>$value)<div><dt>{{ $answerLabels[$key]??$key }}</dt><dd>{{ $key==='department_id'?($departments[$value]??'الكلية بالكامل'):($key==='employment'?($employment[$value]??$value):(is_array($value)?implode('، ',$value):$value)) }}</dd></div>@endforeach</dl>
<p>الاستلام: {{ $item->created_at->timezone('Asia/Baghdad')->format('Y-m-d H:i') }}. موعد المتابعة: {{ $item->due_at->timezone('Asia/Baghdad')->format('Y-m-d H:i') }}.</p><p>تأكيد البريد: {{ $item->acknowledged_at?$item->acknowledged_at->timezone('Asia/Baghdad')->format('Y-m-d H:i'):'لم يسجل إرسال عبر ناقل بريد فعلي' }}.</p>
<form method="post" action="{{ route('admin_ministry_feedback_update',$item) }}">@csrf<label for="message-state-{{ $item->id }}">حالة المتابعة</label><select class="form-control mb-3" id="message-state-{{ $item->id }}" name="status">@foreach($statuses as $state=>$label)<option value="{{ $state }}" @selected($item->status===$state)>{{ $label }}</option>@endforeach</select><label for="message-notes-{{ $item->id }}">ملاحظات داخلية</label><textarea class="form-control mb-3" id="message-notes-{{ $item->id }}" name="internal_notes" rows="3" maxlength="10000">{{ $item->internal_notes }}</textarea><button class="btn btn-primary">حفظ المتابعة</button></form>
</div></details>@endforeach
@if($items->isEmpty())<div class="card"><div class="card-body">لا توجد مراسلات مطابقة.</div></div>@endif
{{ $items->links() }}
@endsection
