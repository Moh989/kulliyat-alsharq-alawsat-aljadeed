@extends('admin.layout.app')
@section('heading','طلب تعديل محتوى منشور')
@section('main_content')
@include('admin.editorial.navigation')
<div class="card"><div class="card-body"><h2 class="h5">{{ \App\Support\Editorial::title($item) }}</h2><p>اكتب التصحيح وارفع البديل هنا. لا يتغير المنشور قبل موافقة المدقق، والملف المقترح خاص بالطلب.</p>
<form method="post" enctype="multipart/form-data" action="{{ route('admin_editorial_request_store',[$type,$item->id]) }}">@csrf<input type="hidden" name="base_hash" value="{{ old('base_hash',$baseHash) }}">
<div class="form-group mb-3"><label for="change-kind">نوع الطلب *</label><select id="change-kind" name="kind" class="form-control" data-request-kind>@foreach(['text'=>'طلب تعديل نص','attachment'=>'طلب استبدال صورة أو مرفق','both'=>'تعديل نص واستبدال مرفق'] as $key=>$label)<option value="{{ $key }}" @selected(old('kind','text')===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="form-group mb-4"><label for="change-reason">سبب طلب التعديل *</label><textarea id="change-reason" name="reason" class="form-control" required rows="3" maxlength="3000">{{ old('reason') }}</textarea></div>
<div data-request-text><h2 class="h5">المحتوى بعد التصحيح</h2><div class="row">@foreach(\App\Support\Editorial::fields($type) as $field=>$label)<div class="col-12 {{ str_contains($field,'detail')||str_starts_with($field,'body_')?'':'col-lg-6' }} mb-3"><label for="proposed-{{ $field }}">{{ $label }}</label>
@if(str_contains($field,'detail')||str_starts_with($field,'body_'))<textarea id="proposed-{{ $field }}" class="form-control" name="proposed[{{ $field }}]" data-content-editor data-editor-images="0" data-editor-language="{{ str_ends_with($field,'_en')?'en':'ar' }}" rows="10">{{ old('proposed.'.$field,$item->$field) }}</textarea>@else<input id="proposed-{{ $field }}" class="form-control" name="proposed[{{ $field }}]" dir="{{ str_ends_with($field,'_en')?'ltr':'rtl' }}" maxlength="255" value="{{ old('proposed.'.$field,$item->$field) }}">@endif
</div>@endforeach</div></div>
<div data-request-files><h2 class="h5">الصور والمرفقات البديلة</h2><p>اختر الملفات التي تريد استبدالها فقط. الصور حتى5 ميغابايت، والمستندات حتى32 ميغابايت.</p><div class="row">@foreach(\App\Support\Editorial::fileFields($type) as $field=>$label)<div class="col-12 col-lg-6 mb-3"><label for="replacement-{{ $field }}">{{ $label }}</label><input id="replacement-{{ $field }}" class="form-control" type="file" name="files[{{ $field }}]" accept="{{ ($field==='document_en'||($type==='resource'&&$field==='document'&&\App\Support\ResourceDocuments::organization($item)))?'.pdf,.jpg,.jpeg,.png,.webp':(in_array($field,['document','document_en'])?'.pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt':($field==='attachment'?'.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt':'image/jpeg,image/png,image/webp')) }}"></div>@endforeach</div></div>
<button type="submit" class="btn btn-primary">إرسال طلب التعديل للمدقق</button>
</form></div></div>
@endsection
