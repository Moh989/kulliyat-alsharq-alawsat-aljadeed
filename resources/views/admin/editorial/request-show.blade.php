@extends('admin.layout.app')
@section('heading','مراجعة طلب التعديل #'.$item->id)
@section('main_content')
@include('admin.editorial.navigation')
<div class="card"><div class="card-body"><h2 class="h5">{{ $item->before['post_title']??$item->before['page_title']??$item->before['title_ar']??'المحتوى' }}</h2><p><strong>الناشر:</strong> {{ $item->requester_name }} · <strong>الحالة:</strong> {{ ['pending'=>'بانتظار المراجعة','approved'=>'مقبول ومطبّق','rejected'=>'مرفوض'][$item->status] }}</p><p><strong>تاريخ التقديم — بغداد:</strong> <time dir="ltr">{{ $item->created_at->setTimezone('Asia/Baghdad')->format('Y-m-d H:i:s.u P') }}</time></p><p class="meuc-change-reason"><strong>سبب الطلب:</strong> {{ $item->reason }}</p>
@if($item->decided_at)<p><strong>قرار:</strong> {{ $item->reviewer_name }} · <time dir="ltr">{{ $item->decided_at->setTimezone('Asia/Baghdad')->format('Y-m-d H:i:s.u P') }}</time></p>@if($item->decision_reason)<div class="alert {{ $item->status==='rejected'?'alert-danger':'alert-info' }}"><strong>{{ $item->status==='rejected'?'سبب الرفض':'ملاحظة المراجعة' }}:</strong> {{ $item->decision_reason }}</div>@endif
@endif
@if($item->status==='pending'&&$stale)<div class="alert alert-warning">المحتوى الحالي تغيّر بعد تقديم الطلب أو لم يعد موجوداً. الموافقة مقفلة حتى لا يُستبدل تعديل أحدث بنسخة قديمة. يمكن رفض الطلب مع توضيح الحاجة إلى إعادة تقديمه.</div>@endif
@if($target&&\App\Support\Editorial::reviewer())<a class="btn btn-outline-primary" href="{{ \App\Support\Editorial::editUrl($target) }}">فتح المحتوى الحالي</a>@endif
</div></div>
@include('admin.editorial.comparison',['before'=>$item->before,'after'=>array_merge($item->before,$item->proposed),'type'=>$item->entity_type,'change'=>$item,'onlyFields'=>array_keys($item->proposed)])
<div class="meuc-audit-grid">
<div class="card"><div class="card-body"><h2 class="h5">الملفات وقت تقديم الطلب</h2>@foreach(($item->before['_assets']??[]) as $url=>$file)<div class="meuc-audit-file">@if(str_starts_with($file['mime'],'image/'))<img src="{{ route('admin_editorial_request_before_file',[$item,$loop->index,'preview'=>1]) }}" alt="النسخة السابقة" loading="eager">@endif<a href="{{ route('admin_editorial_request_before_file',[$item,$loop->index]) }}">تنزيل النسخة السابقة — {{ $file['name'] }}</a></div>@endforeach</div></div>
<div class="card"><div class="card-body"><h2 class="h5">البديل المقترح</h2>@forelse(($item->files??[]) as $field=>$file)<div class="meuc-audit-file"><strong>{{ \App\Support\Editorial::fileFields($item->entity_type)[$field]??'ملف بديل' }}</strong>@if(str_starts_with($file['mime'],'image/'))<img src="{{ route('admin_editorial_request_file',[$item,$field,'preview'=>1]) }}" alt="الملف المقترح" loading="eager">@endif<a href="{{ route('admin_editorial_request_file',[$item,$field]) }}">{{ $file['name'] }}</a></div>@empty<p>لا يوجد استبدال ملفات في هذا الطلب.</p>@endforelse</div></div>
</div>
@if($item->status==='pending'&&\App\Support\Editorial::reviewer()&&(auth('admin')->user()->user_type==='admin'||(int)$item->requester_id!==(int)auth('admin')->id()))<div class="card"><div class="card-body"><h2 class="h5">قرار المراجعة</h2><form method="post" action="{{ route('admin_editorial_request_decide',$item) }}">@csrf<label for="decision-reason">سبب الرفض / ملاحظة الموافقة</label><textarea id="decision-reason" name="decision_reason" class="form-control mb-3" rows="3" maxlength="3000">{{ old('decision_reason') }}</textarea><p>سبب الرفض إلزامي ويظهر للناشر.</p><div class="meuc-content-shortcuts"><button class="btn btn-primary" name="decision" value="approve" @disabled($stale)>الموافقة وتطبيق التعديل</button><button class="btn btn-danger" name="decision" value="reject">رفض الطلب مع السبب</button></div></form></div></div>@endif
@if($item->status==='approved'&&\App\Support\Editorial::reviewer())<a class="btn btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>$item->entity_type,'entity_id'=>$item->entity_id]) }}">عرض سجل التعديلات قبل وبعد</a>@endif

@if($item->status==='pending'&&auth('admin')->user()->user_type==='auditor'&&(int)$item->requester_id===(int)auth('admin')->id())
<div class="alert alert-info">هذا طلبك؛ يراجعه مدير الموقع أو مدقق آخر.</div>
@endif

@endsection
