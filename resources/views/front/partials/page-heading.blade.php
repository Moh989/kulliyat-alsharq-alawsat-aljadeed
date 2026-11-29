<div class="meuc-page-heading"><div class="meuc-container">
    <nav class="meuc-breadcrumb" aria-label="{{ $isEnglish ? 'Breadcrumb' : 'مسار الصفحة' }}"><a href="{{ route('home') }}"><i class="fas fa-home" aria-hidden="true"></i>{{ HOME }}</a>@foreach(($trail ?? []) as $crumbLabel => $crumbUrl)<span aria-hidden="true">/</span><a href="{{ $crumbUrl }}">{{ $crumbLabel }}</a>@endforeach<span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span></nav>
    <p class="meuc-eyebrow">{{ $eyebrow ?? 'MIDDLE EAST UNIVERSITY COLLEGE' }}</p>
    <h1>{{ $title }}</h1>
    @isset($intro)<p class="meuc-page-intro">{{ $intro }}</p>@endisset
</div></div>
