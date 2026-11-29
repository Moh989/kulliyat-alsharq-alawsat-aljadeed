@extends('admin.layout.app')

@section('heading', 'تعديل انفوغراف')

@section('button')
<a href="{{ route('admin_infograph_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض جميع الانفوغراف</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_infograph_update',$infograph_data->id) }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>Existing الصورة *</label>
                            <div>
                                <img src="{{ asset('uploads/'.$infograph_data->infograph) }}" alt="" style="width:200px;">
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label>تغيير الصورة *</label>
                            <div><input type="file" name="infograph"></div>
                        </div>
                        <div class="form-group mb-3">
                            <label>العنوان *</label>
                            <input type="text" class="form-control" name="caption" value="{{ $infograph_data->caption }}">
                        </div>
                        <div class="form-group mb-3">
                            <label>اختيار اللغة</label>
                            <select name="language_id" class="form-control">
                                @foreach($global_language_data as $row)
                                <option value="{{ $row->id }}" @if($row->id == $infograph_data->language_id) selected @endif>{{ $row->name }}</option>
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
@endsection