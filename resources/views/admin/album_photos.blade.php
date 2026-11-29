@extends('admin.layout.app')

@section('heading', 'Photos in Album: ' . $album->name)

@section('button')
<div>
    <a href="{{ route('admin_album_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> View Albums</a>
    <a href="{{ route('admin_photo_create') }}?album_id={{ $album->id }}" class="btn btn-success"><i class="fas fa-plus"></i> Add Photo</a>
    <a href="{{ route('admin_photo_bulk_upload', $album->id) }}" class="btn btn-info"><i class="fas fa-upload"></i> Bulk Upload</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    @if(count($photos) == 0)
                        <div class="alert alert-info">
                            No photos found in this album. <a href="{{ route('admin_photo_create') }}?album_id={{ $album->id }}">Add photos</a> or use <a href="{{ route('admin_photo_bulk_upload', $album->id) }}">bulk upload</a>.
                        </div>
                    @else
                        <div class="row">
                            @foreach($photos as $photo)
                                <div class="col-md-3 mb-4">
                                    <div class="card">
                                        <img src="{{ asset('uploads/'.$photo->photo) }}" class="card-img-top" alt="{{ $photo->caption }}">
                                        <div class="card-body">
                                            <h5 class="card-title">{{ $photo->caption }}</h5>
                                            <div class="btn-group">
                                                <a href="{{ route('admin_photo_edit', $photo->id) }}" class="btn btn-primary btn-sm">Edit</a>
                                                <a href="{{ route('admin_photo_delete', $photo->id) }}" class="btn btn-danger btn-sm" onClick="return confirm('Are you sure?');">Delete</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
