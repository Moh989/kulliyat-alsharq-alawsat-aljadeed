@extends('admin.layout.app')
@section('heading','سلايدر لماذا كليتنا')
@section('button')<a class="btn btn-outline-primary" href="{{ route('home') }}#why-our-college" target="_blank" rel="noopener">عرض القسم في الموقع <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>@endsection
@section('main_content')
<link rel="stylesheet" href="{{ asset('meuc-design/admin-why-slider.css') }}?v={{ filemtime(base_path('public/meuc-design/admin-why-slider.css')) }}">
<script src="{{ asset('meuc-design/admin-why-slider.js') }}?v={{ filemtime(base_path('public/meuc-design/admin-why-slider.js')) }}" defer></script>
@include('admin.content.navigation')
<div class="why-admin-intro"><div><h2>صور تروي الحياة في كليتنا</h2><p>أضف الصور ورتّبها واضبط الجزء الظاهر منها. تظهر التغييرات في قسم «لماذا كليتنا» بعد الحفظ.</p></div><span><bdi dir="ltr">{{ count($config['slides']) }} / {{ \App\Support\WhyCollegeSlider::MAX_SLIDES }}</bdi> صورة</span></div>
<div class="why-admin-layout" data-why-admin>
    <aside class="card why-admin-list"><div class="card-body">
        <div class="why-admin-list-heading"><h2>صور القسم</h2><a class="btn btn-sm btn-primary" href="{{ route('admin_content_why_slider',['slide'=>'new']) }}"><i class="fas fa-plus" aria-hidden="true"></i> صورة جديدة</a></div>
        <form action="{{ route('admin_content_why_slider_order') }}" method="post" data-why-order>@csrf<input type="hidden" name="revision" value="{{ $revision }}">
            <ol class="why-admin-rows">
                @forelse($config['slides'] as $slide)
                <li class="why-admin-row {{ $editing['id']===$slide['id']?'is-current':'' }}" data-why-order-row><input type="hidden" name="order[]" value="{{ $slide['id'] }}">
                    <a href="{{ route('admin_content_why_slider',['slide'=>$slide['id']]) }}" @if($editing['id']===$slide['id']) aria-current="page" @endif><img src="{{ asset(\App\Support\WhyCollegeSlider::image($slide)) }}" alt="" width="88" height="72"><span><strong>{{ $slide['caption_ar'] ?: 'صورة بدون عنوان' }}</strong><small>{{ $slide['enabled']?'ظاهرة في السلايدر':'مخفية' }}</small></span></a>
                    <div class="why-admin-order-buttons"><button type="button" data-why-move="up" aria-label="تقديم الصورة في الترتيب" @disabled($loop->first)><i class="fas fa-arrow-up" aria-hidden="true"></i></button><button type="button" data-why-move="down" aria-label="تأخير الصورة في الترتيب" @disabled($loop->last)><i class="fas fa-arrow-down" aria-hidden="true"></i></button></div>
                </li>
                @empty<li class="why-admin-empty">أضف أول صورة ليظهر سلايدر القسم.</li>@endforelse
            </ol>
            @if(count($config['slides'])>1)<button type="submit" class="btn btn-outline-primary w-100" data-why-save-order disabled>حفظ ترتيب الصور</button>@endif
        </form>
        <a class="why-admin-text-link" href="{{ route('admin_content_home') }}#why-college-copy">تعديل نص «لماذا كليتنا» <i class="fas fa-arrow-left" aria-hidden="true"></i></a>
    </div></aside>
    <div class="why-admin-editor">
        <div class="card"><div class="card-body">
            <div class="why-admin-editor-heading"><h2>{{ $editing['id']?'تعديل الصورة':'إضافة صورة جديدة' }}</h2><div class="why-admin-language" role="group" aria-label="لغة المعاينة"><button type="button" class="is-active" data-why-preview-lang="ar" aria-pressed="true">عربي</button><button type="button" data-why-preview-lang="en" aria-pressed="false">English</button></div></div>
            <div class="why-admin-preview" data-why-preview style="--why-x:{{ $editing['focal_x'] }}%;--why-y:{{ $editing['focal_y'] }}%">
                @php($previewImage=\App\Support\WhyCollegeSlider::image($editing))
                <img @if($previewImage) src="{{ asset($previewImage) }}" @endif alt="معاينة الصورة" data-why-preview-image @if(!$previewImage) hidden @endif>
                <span class="why-admin-preview-empty" data-why-preview-empty @if($previewImage) hidden @endif><i class="far fa-image" aria-hidden="true"></i>اختر صورة للمعاينة</span>
                <strong data-why-preview-caption>{{ $editing['caption_ar'] }}</strong>
            </div>
            <p class="why-admin-help">معاينة القصّ والعنوان قبل الحفظ. يُعرض السلايدر بحجم يتناسب مع الموبايل والحاسبة.</p>
            <form action="{{ $editing['id']?route('admin_content_why_slider_update',$editing['id']):route('admin_content_why_slider_store') }}" method="post" enctype="multipart/form-data" data-why-slide-form>@csrf<input type="hidden" name="revision" value="{{ $revision }}">
                <div class="form-group"><label for="why-image">{{ $editing['id']?'استبدال الصورة':'الصورة الجديدة' }}</label><input type="file" name="image" id="why-image" class="form-control" accept="image/jpeg,image/png,image/webp" @required(!$editing['id'])><small class="form-text text-muted">JPG، PNG أو WebP · حتى8 ميغابايت · يفضّل صورة أفقية واضحة بقياس1280 ×960.</small></div>
                <fieldset class="why-admin-fieldset"><legend>النصوص حسب لغة الموقع</legend><div class="row">
                    @foreach(['ar'=>'العربية','en'=>'الإنكليزية'] as $lang=>$label)
                    <div class="col-md-6"><div class="form-group"><label for="why-caption-{{ $lang }}">عنوان الصورة — {{ $label }}</label><input class="form-control" id="why-caption-{{ $lang }}" name="caption_{{ $lang }}" maxlength="200" dir="{{ $lang==='en'?'ltr':'rtl' }}" value="{{ old('caption_'.$lang,$editing['caption_'.$lang]) }}"><small class="form-text text-muted">اختياري، يظهر أسفل الصورة.</small></div><div class="form-group"><label for="why-alt-{{ $lang }}">وصف الصورة — {{ $label }}</label><input class="form-control" id="why-alt-{{ $lang }}" name="alt_{{ $lang }}" maxlength="200" dir="{{ $lang==='en'?'ltr':'rtl' }}" value="{{ old('alt_'.$lang,$editing['alt_'.$lang]) }}"><small class="form-text text-muted">وصف موجز للصورة لقارئات الشاشة.</small></div></div>
                    @endforeach
                </div></fieldset>
                <fieldset class="why-admin-fieldset"><legend>ضبط موضع الصورة</legend><p class="why-admin-help">حرّك المؤشرين حتى يظهر الجزء الأهم داخل الإطار.</p><div class="row">
                    @foreach(['focal_x'=>'الموضع الأفقي','focal_y'=>'الموضع العمودي'] as $field=>$label)<div class="col-md-6 form-group"><label class="why-admin-range-label" for="why-{{ $field }}">{{ $label }} <output for="why-{{ $field }}">{{ old($field,$editing[$field]) }}%</output></label><input id="why-{{ $field }}" class="why-admin-range" type="range" name="{{ $field }}" min="0" max="100" value="{{ old($field,$editing[$field]) }}"></div>@endforeach
                </div></fieldset>
                <div class="why-admin-save"><label><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked(old('enabled',$editing['enabled']))> إظهار هذه الصورة</label><button type="submit" class="btn btn-primary"><i class="fas fa-check" aria-hidden="true"></i> {{ $editing['id']?'حفظ تعديلات الصورة':'إضافة الصورة' }}</button></div>
            </form>
            @if($editing['id'])<form method="post" action="{{ route('admin_content_why_slider_delete',$editing['id']) }}" data-why-delete class="why-admin-delete">@csrf<input type="hidden" name="revision" value="{{ $revision }}"><button class="btn btn-sm btn-outline-danger" type="submit">حذف هذه الصورة</button></form>@endif
        </div></div>
        <section class="card" aria-labelledby="why-slider-settings-title"><div class="card-body"><h2 class="h5" id="why-slider-settings-title">إعدادات عرض السلايدر</h2><form method="post" action="{{ route('admin_content_why_slider_settings') }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}">
            <div class="why-admin-switches">@foreach(['enabled'=>'إظهار سلايدر الصور في القسم','autoplay'=>'تبديل الصور تلقائياً'] as $field=>$label)<label><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked($config['settings'][$field])> {{ $label }}</label>@endforeach</div>
            <div class="row"><div class="col-md-6 form-group"><label for="why-interval">مدة عرض الصورة — بالثواني</label><input class="form-control" type="number" id="why-interval" name="interval" min="4" max="20" value="{{ $config['settings']['interval'] }}" required></div><div class="col-md-6 form-group"><label for="why-transition">مدة التلاشي — بالملّي ثانية</label><input class="form-control" type="number" id="why-transition" name="transition_ms" min="250" max="1500" step="50" value="{{ $config['settings']['transition_ms'] }}" required></div></div>
            <p class="why-admin-help">الحركة تتوقف عند مرور الماوس أو التركيز على الأزرار، وخارج الشاشة. إعداد تقليل الحركة لدى الزائر يوقف التبديل التلقائي. إخفاء السلايدر يبقي نص القسم ظاهراً.</p>
            <div class="why-admin-settings-actions"><button type="submit" class="btn btn-primary">حفظ إعدادات العرض</button><a href="{{ route('admin_editorial_revisions',['type'=>'site_content']) }}">سجل التعديلات <i class="fas fa-arrow-left" aria-hidden="true"></i></a></div>
        </form></div></section>
    </div>
</div>
@endsection
