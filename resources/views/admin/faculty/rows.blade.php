@php
    $prefix=$group.'['.$index.']';$row=$row??[];
    $fields=match($group){
        'sections'=>['title_ar'=>['عنوان القسم بالعربية','text',true,200],'title_en'=>['عنوان القسم بالإنكليزية','text',false,200],'body_ar'=>['المحتوى العربي','textarea',false,20000],'body_en'=>['المحتوى الإنكليزي','textarea',false,20000]],
        'contacts'=>['type'=>['المنصة','contact',true,0],'label_ar'=>['اسم الرابط بالعربية — اختياري','text',false,100],'label_en'=>['اسم الرابط بالإنكليزية — اختياري','text',false,100],'url'=>['رابط التواصل','url',true,4096]],
        'research'=>['title_ar'=>['عنوان البحث / المنشور','text',true,1000],'title_en'=>['عنوان البحث بالإنكليزية','text',false,1000],'url'=>['رابط البحث أو صفحة النشر','url',true,4096],'journal'=>['المجلة أو جهة النشر','text',false,500],'year'=>['سنة النشر','number',false,4],'doi'=>['معرّف DOI — اختياري','text',false,300],'indexing'=>['الفهرسة — اختياري','indexing',false,0]],
    };
@endphp
<div class="meuc-faculty-row" data-faculty-row>
<input type="hidden" data-field="id" name="{{ $prefix }}[id]" value="{{ $row['id']??'' }}">
<div class="meuc-faculty-row-heading"><strong data-row-label>{{ ['sections'=>'قسم محتوى','contacts'=>'رابط تواصل','research'=>'بحث / منشور'][$group] }}</strong><div class="meuc-content-shortcuts"><button type="button" class="btn btn-sm btn-light" data-row-up aria-label="نقل العنصر للأعلى">↑</button><button type="button" class="btn btn-sm btn-light" data-row-down aria-label="نقل العنصر للأسفل">↓</button><button type="button" class="btn btn-sm btn-outline-danger" data-row-remove>إزالة</button></div></div>
<div class="row">@foreach($fields as $field=>[$label,$type,$required,$max])
@php $id='faculty-'.$group.'-'.$index.'-'.$field; @endphp
<div class="col-12 {{ $type==='textarea'?'col-xl-6':'col-lg-6' }} mb-3"><label for="{{ $id }}">{{ $label }}{{ $required?' *':'' }}</label>
@if($type==='textarea')<textarea class="form-control" rows="6" id="{{ $id }}" data-field="{{ $field }}" name="{{ $prefix }}[{{ $field }}]" maxlength="{{ $max }}" dir="{{ str_ends_with($field,'_en')?'ltr':'auto' }}">{{ $row[$field]??'' }}</textarea>
@elseif($type==='contact')<select class="form-control" id="{{ $id }}" data-field="{{ $field }}" name="{{ $prefix }}[{{ $field }}]">@foreach(\App\Support\FacultyEditor::CONTACTS as $key=>$definition)<option value="{{ $key }}" @selected(($row[$field]??'website')===$key)>{{ $definition[0] }}</option>@endforeach</select>
@elseif($type==='indexing')<select class="form-control" id="{{ $id }}" data-field="{{ $field }}" name="{{ $prefix }}[{{ $field }}]"><option value="">غير محدد</option>@foreach(['Scopus','Clarivate','Local','Other'] as $value)<option value="{{ $value }}" @selected(($row[$field]??'')===$value)>{{ $value }}</option>@endforeach</select>
@else<input class="form-control" id="{{ $id }}" type="{{ $type }}" data-field="{{ $field }}" name="{{ $prefix }}[{{ $field }}]" value="{{ $row[$field]??'' }}" @required($required) @if($type==='number') min="1900" max="2100" @else maxlength="{{ $max }}" @endif dir="{{ $type==='url'||str_ends_with($field,'_en')||$field==='doi'?'ltr':'auto' }}">@endif
@error($group.'.'.$index.'.'.$field)<small class="text-danger">{{ $message }}</small>@enderror
</div>@endforeach</div>
<label class="meuc-checkbox"><input type="hidden" data-field="visible" name="{{ $prefix }}[visible]" value="0"><input type="checkbox" data-field="visible" name="{{ $prefix }}[visible]" value="1" @checked($row['visible']??true)> إظهار هذا العنصر في الملف المنشور</label>
</div>
