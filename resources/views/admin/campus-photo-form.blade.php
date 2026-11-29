@php $campusPhotoPath = \App\Support\CampusPhoto::path(); @endphp
<section id="campus-photo-settings" class="border rounded p-3 mb-4" aria-labelledby="campus-photo-heading" style="scroll-margin-top:90px">
    <h2 id="campus-photo-heading" class="h5">صورة الحرم الجامعي</h2>
    <p class="text-muted">صورة الواجهة المعتمدة في خلفيات الموقع وصفحات الأقسام. صور «لماذا كليتنا» تُدار من تبويب سلايدر لماذا كليتنا.</p>
    <div class="row align-items-center">
        <div class="col-12 col-md-4 mb-3">
            <a href="{{ asset($campusPhotoPath) }}" target="_blank" rel="noopener" aria-label="فتح صورة الحرم الجامعي الحالية">
                <img id="campus-photo-current" src="{{ asset($campusPhotoPath) }}" alt="صورة الحرم الجامعي الحالية"
                     width="240" height="277" style="display:block;width:100%;max-width:240px;height:auto;aspect-ratio:1100/1271;object-fit:cover;border-radius:12px">
            </a>
            <small class="text-muted d-block mt-2">الصورة الحالية — اضغط لعرضها بالحجم الكامل.</small>
        </div>
        <div class="col-12 col-md-8">
            @if(session('campus_photo_saved'))
                <div class="alert alert-success" role="status">{{ session('campus_photo_saved') }}</div>
            @endif
            <form action="{{ route('admin_campus_photo_update') }}" method="post" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="action" value="upload">
                <div class="form-group mb-3">
                    <label for="campus-photo-upload">تبديل صورة الحرم الجامعي</label>
                    <input id="campus-photo-upload" class="form-control" type="file" name="campus_photo"
                           accept="image/jpeg,image/png,image/webp" required aria-describedby="campus-photo-help">
                    <small id="campus-photo-help" class="form-text text-muted">JPG أو PNG أو WebP، حتى 5 ميغابايت. يفضّل صورة عمودية بقياس 1100 × 1271 بكسل.</small>
                    @error('campus_photo')
                        <div class="text-danger" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary mb-2">حفظ صورة الحرم الجامعي</button>
            </form>
            @if($campusPhotoPath !== \App\Support\CampusPhoto::DEFAULT_PATH)
                <form action="{{ route('admin_campus_photo_update') }}" method="post" class="mt-2">
                    @csrf
                    <input type="hidden" name="action" value="reset">
                    <button type="submit" class="btn btn-outline-secondary">استرجاع صورة الواجهة البيج المعتمدة</button>
                </form>
            @endif
        </div>
    </div>
</section>
