<nav class="meuc-content-tabs mb-4" aria-label="إدارة النشر والمراجعة">
@php($editorialNavItems = collect(\App\Support\AdminNavigation::groups(auth('admin')->user()->user_type, auth('admin')->user()->depart_id))->pluck('items')->flatten(1)->keyBy('route'))
@foreach(['admin_editorial'=>'مركز النشر والمراجعة','admin_post_show'=>'الأخبار','admin_dynamicPages_show'=>'الصفحات الديناميكية','admin_ministry_resources'=>'المحتوى المؤسسي','admin_editorial_requests'=>\App\Support\Editorial::reviewer()?'طلبات الناشرين':'طلباتي ونتائج المراجعة','admin_editorial_revisions'=>'سجل التعديلات'] as $route=>$label)
@if(!$editorialNavItems->has($route))@continue @endif
@php($editorialTabActive = \App\Support\AdminNavigation::active($editorialNavItems[$route]))
<a href="{{ route($route) }}" class="{{ $editorialTabActive ? 'active' : '' }}" @if($editorialTabActive) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
