@php
    $page=$page_single??null;
    $legacyEnglish=$page && $global_language_data->firstWhere('id',$page->language_id)?->short_name==='en';
    $baseLanguage=$global_language_data->firstWhere('short_name','ar')?->id ?? $global_language_data->firstWhere('is_default','Yes')?->id;
@endphp
<div class="section-body">
    <form action="{{ $page ? route('admin_dynamicPages_update',$page->id) : route('admin_dynamicPages_store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="card"><div class="card-body">
            @include('admin.dynamicPages.placement')
            @if($page && \App\Support\Editorial::reviewer())<p><a class="btn btn-sm btn-outline-primary" href="{{ route('admin_dynamicPages_links',['department'=>$page->depart_id,'locale'=>'ar']) }}">ترتيب روابط الصفحات وأماكن ظهورها</a></p>@endif
            <input type="hidden" name="language_id" value="{{ $baseLanguage }}">
            <p class="text-muted mb-4">أضف النسختين من الصفحة نفسها؛ يعرض الموقع العنوان والمحتوى حسب لغة الزائر. يمكنك إكمال الترجمة الإنكليزية لاحقاً.</p>
            <div class="row" data-page-translations>
                <section class="col-12 col-xl-6 mb-4" aria-labelledby="dynamic-ar-heading">
                    <h2 class="h5 mb-3" id="dynamic-ar-heading">المحتوى بالعربية</h2>
                    <div class="form-group mb-3"><label for="dynamic-page-title">عنوان الصفحة بالعربية *</label><input id="dynamic-page-title" type="text" class="form-control" name="page_title" required maxlength="255" dir="rtl" value="{{ old('page_title',$legacyEnglish?'':($page->page_title??'')) }}"></div>
                    <div class="form-group mb-3"><label for="dynamic-page-detail">محتوى الصفحة بالعربية *</label><textarea id="dynamic-page-detail" name="page_detail" class="form-control" data-content-editor data-content-image-endpoint="{{ route('admin_dynamicPages_image') }}" data-editor-language="ar" dir="rtl" rows="12">{{ old('page_detail',$legacyEnglish?'':($page->page_detail??'')) }}</textarea></div>
                </section>
                <section class="col-12 col-xl-6 mb-4" aria-labelledby="dynamic-en-heading">
                    <h2 class="h5 mb-3" id="dynamic-en-heading">المحتوى بالإنكليزية <small class="text-muted" lang="en">English</small></h2>
                    <div class="form-group mb-3"><label for="dynamic-page-title-en">عنوان الصفحة بالإنكليزية</label><input id="dynamic-page-title-en" type="text" class="form-control" name="page_title_en" maxlength="255" dir="ltr" lang="en" value="{{ old('page_title_en',($page->page_title_en??'')?:($legacyEnglish?$page->page_title:'')) }}"></div>
                    <div class="form-group mb-3"><label for="dynamic-page-detail-en">محتوى الصفحة بالإنكليزية</label><textarea id="dynamic-page-detail-en" name="page_detail_en" class="form-control" data-content-editor data-content-image-endpoint="{{ route('admin_dynamicPages_image') }}" data-editor-language="en" dir="ltr" lang="en" rows="12">{{ old('page_detail_en',($page->page_detail_en??'')?:($legacyEnglish?$page->page_detail:'')) }}</textarea></div>
                </section>
            </div>
            <div class="form-group mb-3">
                <label for="dynamic-page-photo">{{ $page ? 'تغيير الصورة الرئيسية' : 'الصورة الرئيسية (اختيارية)' }}</label>
                @if($page?->page_photo)<div class="mb-2"><img src="{{ asset('uploads/'.$page->page_photo) }}" alt="الصورة الحالية" style="width:240px;max-width:100%"></div>@endif
                <input id="dynamic-page-photo" type="file" name="page_photo" class="form-control" accept="image/jpeg,image/png,image/gif">
            </div>
            <div class="form-group mb-3"><label for="dynamic-page-photo-en">الصورة الرئيسية بالإنكليزية (اختيارية)</label>@if($page?->page_photo_en)<div class="mb-2"><img src="{{ asset('uploads/'.$page->page_photo_en) }}" alt="الصورة الإنكليزية الحالية" style="width:240px;max-width:100%"></div>@endif<input type="file" class="form-control" id="dynamic-page-photo-en" name="page_photo_en" accept="image/jpeg,image/png,image/gif,image/webp"><small class="text-muted">تظهر مع النسخة الإنكليزية؛ تركها فارغة يستخدم الصورة العربية.</small></div>
            <div class="form-group mb-3">
                <label for="dynamic-page-icon">أيقونة رابط الصفحة (اختيارية)</label>
                @if($page?->page_icon)<div class="mb-2"><img src="{{ asset('uploads/'.$page->page_icon) }}" alt="الأيقونة الحالية" width="64" height="64" style="object-fit:contain"></div>@endif
                <input id="dynamic-page-icon" type="file" name="page_icon" class="form-control" accept="image/jpeg,image/png,image/gif">
                <small class="text-muted">يفضل صورة مربعة. تبقى الأيقونة محفوظة عند إخفاء الرابط أو تغيير موقع الصفحة.</small>
            </div>
            <div class="form-group mb-3">
                <label for="show_on_home">إظهار رابط الصفحة في موقعها المحدد؟</label>
                <select name="show_on_home" id="show_on_home" class="form-control">
                    <option value="1" @selected((string) old('show_on_home',$page->show_on_home ?? '0') === '1')>إظهار</option>
                    <option value="0" @selected((string) old('show_on_home',$page->show_on_home ?? '0') !== '1')>إخفاء</option>
                </select>
                <small class="text-muted">يظهر الرابط في صفحة القسم المحدد. قبل تخصيص الروابط تُستعمل هذه الخانة لإظهاره في الرئيسية أيضاً. بعد التخصيص تُدار بطاقات الرئيسية من تبويب الروابط المهمة. إخفاء الرابط يبقي الصفحة متاحة برابطها المباشر.</small>
            </div>
            <div class="form-group mb-3">
                <label for="dynamic-page-share">المشاركة على مواقع التواصل</label>
                <select name="is_share" id="dynamic-page-share" class="form-control">
                    <option value="1" @selected((string) old('is_share',$page->is_share ?? '1') === '1')>تفعيل</option>
                    <option value="0" @selected((string) old('is_share',$page->is_share ?? '1') !== '1')>إيقاف</option>
                </select>
            </div>
            @if(isset($existing_tags) && $existing_tags->isNotEmpty())
                <div class="mb-3"><h2 class="h6">الوسوم الحالية</h2>
                    @foreach($existing_tags as $tag)
                        <span class="d-inline-flex align-items-center border rounded p-2 m-1" style="gap:.5rem">{{ $tag->tag_name }} <a href="{{ route('admin_dynamicPages_delete_tag',[$tag->id,$page->id]) }}" onclick="return confirm('هل تريد حذف هذا الوسم؟')">حذف</a></span>
                    @endforeach
                </div>
            @endif
            <div class="form-group mb-3">
                <label for="dynamic-page-tags">{{ $page ? 'إضافة وسوم' : 'وسوم الصفحة' }}</label>
                <input id="dynamic-page-tags" type="text" class="form-control" name="tags" maxlength="1000" value="{{ old('tags') }}">
                <small class="text-muted">افصل بين الوسوم بفاصلة إنكليزية (,).</small>
            </div>
            <button type="submit" class="btn btn-primary">حفظ الصفحة</button>
            @if($page)<a class="btn btn-outline-primary" href="{{ route('page_detail',$page->id) }}" target="_blank" rel="noopener">معاينة الصفحة</a>@endif
        </div></div>
    </form>
</div>
