@extends('admin.layout.app')
@section('heading','مركز النشر والمراجعة')
@section('main_content')
@include('admin.editorial.navigation')
<div class="alert alert-light border"><strong>صلاحيتك: {{ \App\Support\Editorial::ROLES[auth('admin')->user()->user_type]??auth('admin')->user()->user_type }}</strong>
@if(\App\Support\Editorial::publisher())<p class="mb-0">جهّز المحتوى ثم انشره. بعد النشر اطلب التصحيح من المدقق؛ المحتوى الحالي لا يتغير حتى الموافقة.</p>@else<p class="mb-0">راجع النص والمرفق المقترح قبل الموافقة. الرفض يتطلب سبباً يظهر للناشر، وكل تعديل معتمد يحتفظ بنسخته السابقة.</p>@endif
</div>
<div class="meuc-content-summary">@foreach(['pending'=>['طلبات معلّقة',$pending],'approved'=>['طلبات مقبولة',$approved],'rejected'=>['طلبات مرفوضة',$rejected]] as $status=>$item)<a href="{{ route('admin_editorial_requests',['status'=>$status]) }}"><small>{{ $item[0] }}</small><strong>{{ $item[1] }}</strong></a>@endforeach</div>
<div class="card"><div class="card-body"><h2 class="h5">نشر محتوى جديد</h2><div class="meuc-content-shortcuts"><a class="btn btn-primary" href="{{ route('admin_post_create') }}">نشر خبر أو إعلان</a><a class="btn btn-outline-primary" href="{{ route('admin_dynamicPages_create') }}">إضافة صفحة ديناميكية</a><a class="btn btn-outline-primary" href="{{ route('admin_ministry_resource_create') }}">إضافة محتوى مؤسسي أو وثيقة</a></div></div></div>
@if(auth('admin')->user()->user_type==='admin')<div class="card"><div class="card-body"><a class="btn btn-outline-primary" href="{{ route('admin_user_show') }}">إدارة المستخدمين والصلاحيات</a></div></div>@endif
@endsection
