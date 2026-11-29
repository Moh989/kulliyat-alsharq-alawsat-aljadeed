@extends('admin.layout.app')

@section('heading', 'Edit Photo')

@section('button')
<a href="{{ route('admin_photo_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض جميع الصور</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_photo_update',$photo_data->id) }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>Existing الصورة *</label>
                            <div>
                                <img src="{{ asset('uploads/'.$photo_data->photo) }}" alt="" style="width:200px;">
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label>تغيير الصورة *</label>
                            <div><input type="file" name="photo"></div>
                        </div>
                        <div class="form-group mb-3">
                            <label>العنوان *</label>
                            <input type="text" class="form-control" name="caption" value="{{ $photo_data->caption }}">
                        </div>
                        <div class="form-group mb-3"><label>الوصف بالإنكليزية</label><input type="text" class="form-control" name="caption_en" dir="ltr" maxlength="500" value="{{ old('caption_en', $photo_data->caption_en) }}"></div>
                        <div class="form-group mb-3">
                            <label>اختيار اللغة</label>
                            <select name="language_id" class="form-control" id="language_id">
                                @foreach($global_language_data as $row)
                                <option value="{{ $row->id }}" @if($row->id == $photo_data->language_id) selected @endif>{{ $row->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>اختيار الألبوم</label>
                            <select name="album_id" class="form-control" id="album_id">
                                <option value="">-- بدون ألبوم --</option>
                                @foreach($albums as $album)
                                <option value="{{ $album->id }}" data-language-id="{{ $album->language_id }}" @if($album->id == $photo_data->album_id) selected @endif>{{ $album->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">تحديث</button>
        </div>
    </form>
</div>

<script>
    // اظهار الالبومات التابعة للغة المختارة فقط
    (function () {
        var languageSelect = document.getElementById('language_id');
        var albumSelect = document.getElementById('album_id');
        if (!languageSelect || !albumSelect) return;

        function filterAlbums() {
            var languageId = languageSelect.value;
            var options = albumSelect.querySelectorAll('option[data-language-id]');
            for (var i = 0; i < options.length; i++) {
                var match = options[i].getAttribute('data-language-id') === languageId;
                options[i].hidden = !match;
                options[i].disabled = !match;
                if (!match && options[i].selected) {
                    albumSelect.value = '';
                }
            }
        }

        languageSelect.addEventListener('change', filterAlbums);
        filterAlbums();
    })();
</script>
@endsection
