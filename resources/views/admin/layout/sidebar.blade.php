<aside class="admin-sidebar" id="admin-sidebar" aria-label="قائمة أدوات الإدارة">
    <div class="admin-sidebar-brand">
        <a href="{{ route('admin_home') }}" class="admin-brand-link"><span class="admin-brand-mark" aria-hidden="true"><img src="{{ asset('uploads/'.($global_setting_data->logo ?? 'logo.png')) }}" width="42" height="42" alt="" style="display:block;width:100%;height:100%;object-fit:contain"></span><span><strong>كلية الشرق الأوسط</strong><small>لوحة إدارة الموقع</small></span></a>
        <button type="button" class="admin-icon-button admin-mobile-close" data-admin-menu-close aria-label="إغلاق القائمة"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="admin-sidebar-scroll">
        <label class="admin-sidebar-search" for="admin-nav-search"><i class="fas fa-search" aria-hidden="true"></i><input id="admin-nav-search" type="search" placeholder="ابحث داخل أدوات اللوحة" autocomplete="off" spellcheck="false" aria-label="البحث داخل أدوات لوحة الإدارة" aria-controls="admin-navigation"><button type="button" data-admin-search-clear aria-label="مسح البحث" hidden><i class="fas fa-times" aria-hidden="true"></i></button></label>
        <nav id="admin-navigation" aria-label="أقسام لوحة الإدارة">
            <ul class="sidebar-menu admin-home-link"><li><a href="{{ route('admin_home') }}" class="admin-nav-link {{ request()->routeIs('admin_home','admin_home_2') ? 'is-active' : '' }}" @if(request()->routeIs('admin_home','admin_home_2')) aria-current="page" @endif><i class="fas fa-th-large" aria-hidden="true"></i><span>نظرة عامة</span></a></li></ul>
            <p class="admin-nav-caption">مساحة العمل</p>
            @foreach($adminNavigation as $group)
                @php($groupActive = collect($group['items'])->contains(fn($item) => \App\Support\AdminNavigation::active($item)))
                <details class="admin-nav-group" data-admin-nav-group @if($groupActive) open @endif>
                    <summary><i class="fas {{ $group['icon'] }}" aria-hidden="true"></i><span>{{ $group['label'] }}</span><i class="fas fa-chevron-left admin-group-chevron" aria-hidden="true"></i></summary>
                    <ul class="sidebar-menu">
                        @foreach($group['items'] as $item)
                            @php($itemActive = \App\Support\AdminNavigation::active($item))
                            <li data-admin-nav-item data-search="{{ $group['label'].' '.$item['label'].' '.$item['keywords'] }}"><a href="{{ \App\Support\AdminNavigation::url($item) }}" class="admin-nav-link {{ $itemActive ? 'is-active' : '' }}" @if($itemActive) aria-current="page" @endif><i class="fas {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span></a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
            <p class="admin-nav-empty" role="status" data-admin-search-empty hidden>لا توجد أداة بهذا الاسم. جرّب اسم الصفحة أو نوع المحتوى.</p>
        </nav>
        <div class="admin-sidebar-footer"><i class="fas fa-shield-alt" aria-hidden="true"></i><span>{{ \App\Support\Editorial::ROLES[auth('admin')->user()->user_type] ?? 'إدارة الموقع' }}</span><a href="{{ route('admin_profile') }}">حسابي <i class="fas fa-arrow-left" aria-hidden="true"></i></a></div>
    </div>
</aside>
