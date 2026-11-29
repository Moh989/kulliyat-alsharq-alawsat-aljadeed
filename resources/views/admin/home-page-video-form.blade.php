<form id="home-video-settings" action="{{ route('admin_home_video_update') }}" method="post" class="mb-4">
    @csrf
    <div class="form-group mb-2">
        <label for="meuc-home-video-url">رابط فيديو الصفحة الرئيسية</label>
        <input id="meuc-home-video-url" type="url" name="home_video_url" dir="ltr"
               class="form-control" required maxlength="2048"
               value="{{ is_string(old('home_video_url')) ? old('home_video_url') : \App\Support\HomePageVideo::url() }}">
        @error('home_video_url')
            <div class="text-danger" role="alert">{{ $message }}</div>
        @enderror
    </div>
    <button type="submit" class="btn btn-primary">حفظ رابط الفيديو</button>
    @if(session('meuc_home_video_saved'))
        <span class="ms-2 text-success" role="status">تم حفظ رابط فيديو الصفحة الرئيسية.</span>
    @endif
</form>
