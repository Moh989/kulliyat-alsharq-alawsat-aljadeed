@extends('admin.layout.app')
@section('heading','عرض التعديل #'.$item->id)
@section('main_content')
@include('admin.editorial.navigation')
<div class="card"><div class="card-body"><h2 class="h5">{{ $item->entity_title }}</h2><p><strong>المنفذ:</strong> {{ $item->actor_name }} — {{ \App\Support\Editorial::ROLES[$item->actor_role]??'النظام / حساب سابق' }}</p><p><strong>وقت التعديل بتوقيت بغداد:</strong> <time dir="ltr">{{ $item->created_at->setTimezone('Asia/Baghdad')->format('Y-m-d H:i:s.u P') }}</time></p>@if($item->request_id)<a href="{{ route('admin_editorial_request_show',$item->request_id) }}">الطلب وقرار المراجعة #{{ $item->request_id }}</a>@endif</div></div>
@include('admin.editorial.comparison',['before'=>$item->before,'after'=>$item->after,'type'=>$item->entity_type,'revision'=>$item])
<div class="meuc-audit-grid">@foreach(['before'=>'المرفقات قبل التعديل','after'=>'المرفقات بعد التعديل'] as $side=>$label)<div class="card"><div class="card-body"><h2 class="h5">{{ $label }}</h2>@forelse(($item->$side??[])['_assets']??[] as $url=>$file)<div class="meuc-audit-file">@if(str_starts_with($file['mime'],'image/'))<img src="{{ route('admin_editorial_revision_file',[$item,$side,$loop->index,'preview'=>1]) }}" alt="{{ $label }}" loading="eager">@endif<a href="{{ route('admin_editorial_revision_file',[$item,$side,$loop->index]) }}">{{ $file['name'] }}</a></div>@empty<p>لا توجد ملفات محفوظة لهذه النسخة.</p>@endforelse</div></div>@endforeach</div>
@endsection
