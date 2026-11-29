@extends('admin.layout.app')

@section('heading', 'Edit FAQ')

@section('button')
<a href="{{ route('admin_faq_show') }}" class="btn btn-primary"><i class="fas fa-eye"></i> عرض</a>
@endsection

@section('main_content')
<div class="section-body">
    <form action="{{ route('admin_faq_update',$faq_data->id) }}" method="post">
        @csrf
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label>FAQ العنوان *</label>
                            <input type="text" class="form-control" name="faq_title" value="{{ $faq_data->faq_title }}">
                        </div>
                        <div class="form-group mb-3">
                            <label>FAQ المحتوى *</label>
                            <textarea name="faq_detail" class="form-control " id="summary-ckeditor_ar" cols="30" rows="10">{{ $faq_data->faq_detail }}</textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label>اختيار اللغة</label>
                            <select name="language_id" class="form-control">
                                @foreach($global_language_data as $row)
                                <option value="{{ $row->id }}" @if($row->id == $faq_data->language_id) selected @endif>{{ $row->name }}</option>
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