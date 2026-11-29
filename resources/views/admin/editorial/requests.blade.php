@extends('admin.layout.app')
@section('heading',\App\Support\Editorial::reviewer()?'طلبات تعديل المحتوى':'طلباتي ونتائج المراجعة')
@section('main_content')
@include('admin.editorial.navigation')
<div class="card"><div class="card-body"><form method="get" class="meuc-content-shortcuts mb-4"><label for="request-status">حالة الطلب</label><select id="request-status" name="status" class="form-control" style="max-width:240px"><option value="">كل الحالات</option>@foreach(['pending'=>'بانتظار المدقق','approved'=>'مقبول','rejected'=>'مرفوض'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select><button class="btn btn-primary">تصفية</button></form>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>الطلب</th><th>المحتوى</th><th>الناشر</th><th>الحالة</th><th>تاريخ التقديم — بغداد</th><th>المراجعة</th></tr></thead><tbody>
@forelse($items as $item)<tr><td>#{{ $item->id }} — {{ ['text'=>'تصحيح نص','attachment'=>'استبدال مرفق','both'=>'نص ومرفق'][$item->kind]??$item->kind }}</td><td>{{ $item->before['post_title']??$item->before['page_title']??$item->before['title_ar']??'محتوى محفوظ' }}</td><td>{{ $item->requester_name }}</td><td>{{ ['pending'=>'بانتظار المدقق','approved'=>'مقبول','rejected'=>'مرفوض'][$item->status] }}</td><td dir="ltr">{{ $item->created_at->setTimezone('Asia/Baghdad')->format('Y-m-d H:i:s.u') }}</td><td><a class="btn btn-sm btn-primary" href="{{ route('admin_editorial_request_show',$item) }}">فتح الطلب</a></td></tr>@empty<tr><td colspan="6">لا توجد طلبات بهذه الحالة.</td></tr>@endforelse
</tbody></table></div>{{ $items->links() }}
</div></div>
@endsection
