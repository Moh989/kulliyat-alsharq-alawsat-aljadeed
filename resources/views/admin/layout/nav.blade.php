<nav class="navbar main-navbar admin-topbar" aria-label="شريط لوحة الإدارة">
    <div class="admin-topbar-start">
        <button type="button" class="admin-icon-button" data-admin-menu-toggle aria-controls="admin-sidebar" aria-expanded="true" aria-label="إظهار أو إخفاء قائمة الإدارة"><i class="fas fa-bars" aria-hidden="true"></i></button>
        <button type="button" class="admin-tool-search" data-admin-search-trigger aria-controls="admin-sidebar"><i class="fas fa-search" aria-hidden="true"></i><span>ابحث عن أداة…</span><kbd dir="ltr">⌘ K</kbd></button>
    </div>
    <div class="admin-topbar-end">
        <a class="admin-review-link meuc-editorial-alert" href="{{ route('admin_editorial_requests') }}" aria-label="طلبات التعديل ونتائج المراجعة"><i class="far fa-bell" aria-hidden="true"></i><span class="admin-action-label">طلبات التعديل</span><span class="badge bg-warning text-dark" hidden data-editorial-count data-endpoint="{{ route('admin_editorial_notifications') }}">0</span></a>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="admin-site-link" aria-label="عرض الموقع في تبويب جديد"><span class="admin-action-label">عرض الموقع</span><i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
        <div class="dropdown admin-account">
            <button class="admin-account-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="قائمة حساب {{ auth('admin')->user()->name }}">
                <img src="{{ asset('uploads/'.(auth('admin')->user()->photo ?: 'default.png')) }}" alt="" width="36" height="36">
                <span class="admin-account-info"><strong>{{ auth('admin')->user()->name }}</strong><small>{{ \App\Support\Editorial::ROLES[auth('admin')->user()->user_type] ?? 'إدارة الموقع' }}</small></span>
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('admin_profile') }}"><i class="far fa-user" aria-hidden="true"></i> الملف الشخصي</a></li>
                <li><a class="dropdown-item" href="{{ route('admin_logout') }}"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> تسجيل الخروج</a></li>
            </ul>
        </div>
    </div>
</nav>
