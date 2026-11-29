@extends('admin.layout.app')
@section('heading','أبواب دليل الكلية')
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body"><p>تحكم بعنوان كل باب وترتيبه وظهوره في قوائم الدليل. إخفاء الباب لا يحوّل مواده المنشورة إلى مسودات؛ لإخفاء مادة بعينها افتحها واختر «مسودة» أو «مؤرشف».</p>
<form method="post" action="{{ route('admin_content_directory_save') }}">@csrf
@include('admin.content.layout-rows',['rows'=>$sections,'isHome'=>false])
<button class="btn btn-primary mt-3">حفظ أبواب الدليل</button></form>
</div></div>
@endsection
