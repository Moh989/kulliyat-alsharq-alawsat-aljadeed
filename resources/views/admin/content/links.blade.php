@extends('admin.layout.app')
@section('heading','الروابط المهمة في الرئيسية')
@section('button')<a class="btn btn-outline-primary" href="{{ route('home') }}#important-links" target="_blank" rel="noopener">معاينة الروابط في الموقع</a>@endsection
@section('main_content')
@include('admin.content.navigation')
<div class="card"><div class="card-body"><h2 class="h5">خصّص بطاقات الوصول السريع</h2><p class="mb-2">أضف رابطاً مخصصاً أو اختر من صفحات الموقع ووثائقه. غيّر العناوين باللغتين والأيقونات، وحرّك البطاقات لترتيبها. تبقى التغييرات معلّقة حتى تضغط «حفظ الروابط المهمة».</p><p class="text-muted mb-0">الروابط الحالية موجودة هنا. إخفاء بطاقة أو حذفها يزيلها من الرئيسية فقط. محتوى الصفحات والوثائق وروابط الفوتر يُدار من أقسامه. المواد غير المنشورة لا تظهر للزوار.</p></div></div>
<div class="meuc-content-shortcuts mb-3"><a class="btn btn-outline-primary" href="{{ route('admin_content_home') }}#layout-links-ar">عنوان القسم وظهوره في الرئيسية</a></div>
<form method="post" action="{{ route('admin_content_links_save') }}" data-important-links-editor data-max-items="{{ \App\Support\ImportantLinks::MAX_LINKS }}">@csrf
    <input type="hidden" name="links_form" value="1">
    <input type="hidden" name="revision" value="{{ old('revision',$revision) }}">
    <div data-important-link-rows>
        @foreach(old('items',$items) as $index=>$row)@include('admin.content.link-row')@endforeach
    </div>
    <div class="meuc-links-empty card" data-important-links-empty @if(count(old('items',$items))) hidden @endif><div class="card-body">لا توجد بطاقات. أضف رابطاً جديداً، أو احفظ القائمة فارغة لإخفاء هذا القسم من الرئيسية.</div></div>
    <div class="meuc-links-editor-actions"><button class="btn btn-outline-primary" type="button" data-add-important-link><i class="fas fa-plus" aria-hidden="true"></i> إضافة رابط</button><button class="btn btn-primary" type="submit">حفظ الروابط المهمة</button><a class="btn btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>'site_content']) }}">عرض التعديلات</a></div>
    <template data-important-link-template>@include('admin.content.link-row',['index'=>'__INDEX__','row'=>\App\Support\ImportantLinks::emptyRow()])</template>
</form>
@endsection
