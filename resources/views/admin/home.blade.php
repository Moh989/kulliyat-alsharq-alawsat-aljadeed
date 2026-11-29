@extends('admin.layout.app')
@section('heading', 'نظرة عامة')
@section('main_content')
<div class="admin-welcome">
    <div><span class="admin-welcome-label">إدارة موقع الكلية</span><h2>أهلاً، {{ auth('admin')->user()->name }}</h2><p>كل أدوات المحتوى والمتابعة، مرتبة حتى توصل لعملك بسهولة.</p></div>
    <div class="admin-welcome-actions"><a href="{{ route('admin_post_create') }}"><i class="fas fa-plus" aria-hidden="true"></i> نشر خبر أو إعلان</a><a href="{{ route('admin_editorial_requests') }}"><i class="fas fa-clipboard-check" aria-hidden="true"></i> متابعة الطلبات</a></div>
</div>
<div class="admin-stat-grid" aria-label="إحصاءات المحتوى">
    @foreach($statistics as $stat)
    <a class="admin-stat {{ isset($stat['parameters']['status']) ? 'is-pending' : '' }}" href="{{ route($stat['route'], $stat['parameters'] ?? []) }}"><span><span class="admin-stat-label">{{ $stat['label'] }}</span><strong>{{ number_format($stat['value']) }}</strong></span><span class="admin-stat-icon"><i class="fas {{ $stat['icon'] }}" aria-hidden="true"></i></span></a>
    @endforeach
</div>
<div class="admin-block-heading"><h2>مساحات العمل</h2><span>وصول سريع إلى أدوات إدارة المحتوى</span></div>
<div class="admin-workspace-grid">
    @foreach($adminNavigation as $group)
    <section class="admin-workspace" aria-labelledby="workspace-{{ $group['key'] }}">
        <div class="admin-workspace-title"><i class="fas {{ $group['icon'] }}" aria-hidden="true"></i><h3 id="workspace-{{ $group['key'] }}">{{ $group['label'] }}</h3></div>
        <p>{{ $group['description'] }}</p>
        <div class="admin-workspace-links">@foreach($group['key'] === 'settings' ? $group['items'] : array_slice($group['items'],0,4) as $item)<a href="{{ \App\Support\AdminNavigation::url($item) }}">{{ $item['label'] }}</a>@endforeach</div>
    </section>
    @endforeach
</div>
@if($isAdmin)
<section class="admin-recent" aria-labelledby="admin-recent-heading">
    <div class="admin-recent-header"><h2 id="admin-recent-heading">آخر التعديلات</h2><a href="{{ route('admin_editorial_revisions') }}">عرض السجل بالكامل <i class="fas fa-arrow-left" aria-hidden="true"></i></a></div>
    @if($recentRevisions->isEmpty())<p class="admin-recent-empty">تظهر هنا آخر التعديلات المسجلة على المحتوى.</p>@else
    <ol class="admin-recent-list">@foreach($recentRevisions as $revision)
        <li class="admin-recent-item"><span class="admin-recent-icon"><i class="fas fa-history" aria-hidden="true"></i></span><div class="admin-recent-text"><strong>{{ $revision->entity_title }}</strong><small>{{ $revision->actor_name }} · {{ ['created'=>'إنشاء محتوى','updated'=>'تعديل محتوى','deleted'=>'حذف محتوى'][$revision->event] ?? 'تحديث المحتوى' }}</small></div><time datetime="{{ $revision->created_at->toIso8601String() }}" dir="ltr">{{ $revision->created_at->setTimezone('Asia/Baghdad')->format('Y/m/d · H:i:s') }}</time><a href="{{ route('admin_editorial_revision', $revision) }}">عرض التعديل</a></li>
    @endforeach</ol>
    @endif
</section>
@endif
@endsection
