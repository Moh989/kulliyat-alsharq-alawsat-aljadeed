@extends('admin.layout.app')
@section('heading','استوديو الأقسام')
@section('button')<a class="btn btn-outline-primary" href="{{ route('home') }}#academic-departments" target="_blank" rel="noopener">معاينة في الموقع</a>@endsection
@section('main_content')
<link rel="stylesheet" href="{{ asset('meuc-design/slider-admin.css') }}?v={{ filemtime(public_path('meuc-design/slider-admin.css')) }}">
<link rel="stylesheet" href="{{ asset('meuc-design/departments-admin.css') }}?v={{ filemtime(public_path('meuc-design/departments-admin.css')) }}">
@php
    $visibleCount = $items->filter(fn ($item) => $item->home['visible'])->count();
    $photoCount = $items->filter(fn ($item) => $item->home['image'] !== '')->count();
    $home = $selected?->home;
    $value = fn ($key) => old($key, $home[$key] ?? '');
@endphp
<div class="slider-studio dept-studio" data-dept-studio>
    <div class="studio-intro">
        <div><span class="studio-kicker">ACADEMIC DEPARTMENTS</span><h2>لكل قسم صورته.</h2><p>رتّب الأقسام، واختر ما يظهر منها في الرئيسية، وارفع لكل قسم صورة تعبّر عنه.</p></div>
        <div class="studio-summary"><strong>{{ $visibleCount }}</strong><span>قسم ظاهر من {{ $items->count() }}</span><small>{{ $photoCount }} بصورة · {{ $data['enabled'] ? 'القسم ظاهر في الرئيسية' : 'القسم مخفي من الرئيسية' }}</small></div>
    </div>
    @if(session('success'))<div class="studio-notice" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="studio-error" role="alert"><strong>راجع ما يلي:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if($items->isEmpty())
    <div class="studio-card dept-empty"><h3>لا توجد أقسام أكاديمية بعد</h3><p class="studio-help">أضف قسماً من نوع «قسم» بتصنيف «اكاديمي» وبدون قسم أب، ثم ارجع هنا لترتيبه ورفع صورته.</p><a class="studio-primary" href="{{ route('admin_depart_create') }}">إضافة قسم</a></div>
    @else
    <div class="studio-layout">
        <aside class="studio-sidebar">
            <div class="studio-sidebar-heading"><h3>الأقسام بترتيب الظهور</h3></div>
            <form action="{{ route('admin_home_departments_order',['depart'=>$selected->model->id]) }}" method="post">@csrf<input type="hidden" name="revision" value="{{ $revision }}">
                <ol class="studio-slide-list" data-order-list>
                    @foreach($items as $item)
                    <li class="studio-slide-item {{ $selected->model->id === $item->model->id ? 'is-selected' : '' }} {{ $item->home['visible'] ? '' : 'is-hidden' }}" draggable="true" data-order-id="{{ $item->model->id }}">
                        <input type="hidden" name="order[]" value="{{ $item->model->id }}">
                        <a href="{{ route('admin_home_departments',['depart'=>$item->model->id]) }}" @if($selected->model->id === $item->model->id) aria-current="page" @endif>
                            @if($item->home['image'])<img src="{{ asset($item->home['image_small']) }}" alt="">@else<span class="dept-thumb" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$item->model])</span>@endif
                            <span><strong>{{ $item->model->depart_title }}</strong><small>{{ $item->home['visible'] ? 'ظاهر' : 'مخفي' }} · {{ $item->home['image'] ? 'بصورة' : 'بدون صورة' }}</small></span>
                        </a>
                        <div class="studio-order-buttons"><button type="button" data-order-up aria-label="تقديم {{ $item->model->depart_title }}">↑</button><button type="button" data-order-down aria-label="تأخير {{ $item->model->depart_title }}">↓</button></div>
                    </li>
                    @endforeach
                </ol>
                @if($items->count() > 1)<p class="studio-help">اسحب الأقسام أو استخدم الأسهم، ثم احفظ.</p><button class="studio-secondary studio-order-save" type="submit" data-order-save disabled>حفظ الترتيب</button>@endif
            </form>
            <form class="studio-news-source dept-section-toggle" action="{{ route('admin_home_departments_settings',['depart'=>$selected->model->id]) }}" method="post">@csrf<input type="hidden" name="revision" value="{{ $revision }}">
                <span class="studio-kicker">القسم في الرئيسية</span>
                <label class="studio-switch"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked($data['enabled'])><span>إظهار «الأقسام الأكاديمية» في الصفحة الرئيسية</span></label>
                <button class="studio-secondary" type="submit">حفظ</button>
                <p>الإخفاء هنا يخص الرئيسية فقط. صفحات الأقسام وقائمة الموقع تبقى كما هي. الاسم والرسالة من <a href="{{ route('admin_depart_show') }}">إدارة الأقسام</a>.</p>
            </form>
        </aside>

        <div class="studio-workspace">
            @php
                $departName = $selected->model->depart_title;
                $departNameEn = $selected->model->depart_title_en;
                $hasImage = $home['image'] !== '';
            @endphp
            <section class="studio-preview-card" aria-label="معاينة القسم">
                <div class="studio-preview-toolbar"><div><strong>معاينة مباشرة · {{ $departName }}</strong><span>انقر على الصورة لتحديد الجزء الذي يبقى ظاهراً عند القص.</span></div></div>
                <div class="dept-preview-stage" data-preview style="--x: {{ $value('focal_x') }}%; --y: {{ $value('focal_y') }}%; --shade: {{ $value('overlay') / 100 }};">
                    @foreach(['desktop'=>'الحاسبة · اللوحة الكبيرة','mobile'=>'الموبايل · البطاقة'] as $frame=>$label)
                    <figure class="dept-frame dept-frame-{{ $frame }}">
                        <div class="dept-mock {{ $hasImage ? 'has-photo' : '' }}" data-mock>
                            <img src="{{ $hasImage ? asset($home['image']) : '' }}" alt="" data-mock-img @unless($hasImage) hidden @endunless>
                            <span class="dept-mock-shade" aria-hidden="true"></span>
                            <span class="dept-mock-art" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$selected->model])</span>
                            <span class="dept-mock-icon" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$selected->model])</span>
                            <span class="dept-mock-copy">@if($departNameEn)<small>{{ $departNameEn }}</small>@endif<strong>{{ $departName }}</strong><em>تعرّف على القسم</em></span>
                            <span class="dept-mock-dot" aria-hidden="true"></span>
                        </div>
                        <figcaption>{{ $label }}</figcaption>
                    </figure>
                    @endforeach
                </div>
            </section>

            <form action="{{ route('admin_home_departments_update',$selected->model->id) }}" method="post" enctype="multipart/form-data" id="dept-form" data-dept-form>@csrf<input type="hidden" name="revision" value="{{ $revision }}">
                <fieldset class="studio-card"><legend>صورة القسم</legend>
                    <p class="studio-help">اختر صورة أفقية واضحة من داخل القسم: مختبر، قاعة، أو طلبة أثناء التطبيق. تُضغط الصورة تلقائياً حتى تبقى الصفحة سريعة.</p>
                    <label class="studio-upload" for="dept-image"><span><strong>{{ $hasImage ? 'اختر صورة بديلة' : 'اختر صورة للقسم' }}</strong><small>JPG، PNG أو WebP · حتى 8 ميغابايت · 800 × 500 بكسل على الأقل</small></span><input type="file" id="dept-image" name="image" accept="image/jpeg,image/png,image/webp" data-image-input></label>
                    @if($hasImage)<label class="studio-switch dept-remove"><input type="hidden" name="remove_image" value="0"><input type="checkbox" name="remove_image" value="1" data-remove-image><span>إزالة الصورة الحالية والرجوع إلى تصميم الأيقونة</span></label>@endif
                    <div class="studio-focal-grid">
                        <div class="studio-range"><label for="dept-focal-x">نقطة التركيز · أفقياً <output data-output="focal_x">{{ $value('focal_x') }}%</output></label><input type="range" id="dept-focal-x" name="focal_x" min="0" max="100" value="{{ $value('focal_x') }}" data-range="x"></div>
                        <div class="studio-range"><label for="dept-focal-y">نقطة التركيز · عمودياً <output data-output="focal_y">{{ $value('focal_y') }}%</output></label><input type="range" id="dept-focal-y" name="focal_y" min="0" max="100" value="{{ $value('focal_y') }}" data-range="y"></div>
                    </div>
                    <div class="studio-range"><label for="dept-overlay">تعتيم الصورة خلف النص <output data-output="overlay">{{ $value('overlay') }}%</output></label><input type="range" id="dept-overlay" name="overlay" min="20" max="90" value="{{ $value('overlay') }}" data-range="shade"></div>
                </fieldset>
                <div class="studio-save-bar">
                    <label class="studio-switch"><input type="hidden" name="visible" value="0"><input type="checkbox" name="visible" value="1" @checked(old('visible', $home['visible']))><span>إظهار هذا القسم في الرئيسية</span></label>
                    <div><a class="studio-secondary dept-link" href="{{ route('admin_depart_edit',$selected->model->id) }}">تعديل الاسم والرسالة</a><button class="studio-primary" type="submit">حفظ القسم</button></div>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
<script src="{{ asset('meuc-design/departments-admin.js') }}?v={{ filemtime(public_path('meuc-design/departments-admin.js')) }}" defer></script>
@endsection
