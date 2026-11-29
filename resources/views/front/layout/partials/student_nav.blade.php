@php($studentNavigationGroups=$studentGroups??\App\Support\StudentNavigation::groups($isEnglish))
<div class="meuc-admin-panel meuc-student-panel" aria-labelledby="student-menu-title">
    <div class="meuc-admin-panel-top"><div class="meuc-admin-panel-heading">
        <span class="meuc-admin-panel-mark" aria-hidden="true"><i class="fas fa-user-graduate"></i></span>
        <div><strong id="student-menu-title">{{ $isEnglish?'Student affairs':'شؤون الطلبة' }}</strong><p>{{ $isEnglish?'Study services, guides and campus life':'الخدمات الدراسية والأدلة والحياة الجامعية' }}</p></div>
    </div></div>
    <div class="meuc-student-menu-grid">
        @foreach($studentNavigationGroups as $group)
        <section class="meuc-student-menu-group"><h3><i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i>{{ $group['title'] }}</h3><ul>
            @foreach($group['items'] as $link)
            <li><a href="{{ $link['url'] }}"><span>{{ $link['title'] }}@if($link['context'])<small>{{ $link['context'] }}</small>@endif</span><i class="fas fa-arrow-left" aria-hidden="true"></i></a></li>
            @endforeach
        </ul></section>
        @endforeach
    </div>
    <a class="meuc-student-menu-all" href="{{ route('student_affairs') }}">{{ $isEnglish?'View all student services':'استعرض جميع صفحات شؤون الطلبة' }}<i class="fas fa-arrow-left" aria-hidden="true"></i></a>
</div>
