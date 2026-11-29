@extends('admin.layout.app')

@section('heading', 'Photo Albums')

@section('button')
<div>
    <a href="{{ route('admin_album_create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add Album</a>
</div>
@endsection

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="example1">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Photo</th>
                                    <th>Album Name</th>
                                    <th>Language</th>
                                    <th>Photos</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($albums as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <img src="{{ asset('uploads/albums/'.$row->photo) }}" alt="" style="width:100px;">
                                    </td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->rLanguage->name }}</td>
                                    <td>
                                        <a href="{{ route('admin_album_photos', $row->id) }}" class="btn btn-success btn-sm">
                                            {{ $row->photos->count() }} Photos
                                        </a>
                                    </td>
                                    <td class="pt_10 pb_10">
                                        <a href="{{ route('admin_album_edit', $row->id) }}" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="{{ route('admin_album_delete', $row->id) }}" class="btn btn-danger btn-sm" onClick="return confirm('Are you sure?');">Delete</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
