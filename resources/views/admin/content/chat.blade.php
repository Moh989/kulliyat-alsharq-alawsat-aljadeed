@extends('admin.layout.app')
@section('heading','تشغيل / تعطيل الجات بوت')
@section('button')<a class="btn btn-outline-primary" href="{{ route('home') }}" target="_blank" rel="noopener">عرض الموقع</a>@endsection
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body">
    <h2 class="h5">دردشة الكلية</h2>
    <p>تحكّم بظهور الجات بوت في الرئيسية بالعربية والإنكليزية. يسري التغيير عند فتح الموقع أو تحديث الصفحة.</p>
    <p class="mb-4">الحالة الحالية: <strong class="{{ $enabled?'text-success':'text-muted' }}" data-chat-current-state="{{ $enabled?'enabled':'disabled' }}">{{ $enabled?'مُشغّل':'مُعطّل' }}</strong></p>
    <form method="post" action="{{ route('admin_content_chat_save') }}" class="meuc-content-shortcuts">@csrf
        <button class="btn {{ $enabled?'btn-outline-danger':'btn-primary' }}" type="submit" id="chat-toggle" name="enabled" value="{{ $enabled?'0':'1' }}"><i class="fas {{ $enabled?'fa-pause':'fa-comment-dots' }}" aria-hidden="true"></i> {{ $enabled?'تعطيل الجات بوت':'تشغيل الجات بوت' }}</button>
        <a class="btn btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>'site_content']) }}">عرض التعديلات</a>
    </form>
</div></div>
@endsection
