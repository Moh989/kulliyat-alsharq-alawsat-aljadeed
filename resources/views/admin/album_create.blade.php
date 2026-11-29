@extends('admin.layout.app')

@section('heading', 'Create Album')

@section('button')
<div>
    <a href="{{ route('admin_album_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> View Albums</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin_album_store') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-9">
                                <div class="mb-4">
                                    <label class="form-label">Album Name *</label>
                                    <input type="text" class="form-control" name="name" value="{{ old('name') }}">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Label</label>
                                    <input type="text" class="form-control" name="label" value="{{ old('label') }}">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control h_100" cols="30" rows="10">{{ old('description') }}</textarea>
                                </div>
                                <div class="mb-4"><label class="form-label">اسم الألبوم بالإنكليزية</label><input type="text" class="form-control" dir="ltr" name="name_en" value="{{ old('name_en') }}" maxlength="500"></div>
<div class="mb-4"><label class="form-label">نبذة الألبوم بالإنكليزية</label><textarea class="form-control" dir="ltr" name="description_en">{{ old('description_en') }}</textarea></div>
                                <div class="mb-4">
                                    <label class="form-label">Language *</label>
                                    <select name="language_id" class="form-control">
                                        @foreach($languages as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-4">
                                    <label class="form-label">Album Cover Photo *</label>
                                    <div>
                                        <input type="file" name="photo">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <button type="submit" class="btn btn-primary">Create</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
