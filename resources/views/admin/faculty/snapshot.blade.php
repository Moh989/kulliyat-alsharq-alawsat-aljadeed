@php $labels=\App\Support\FacultyEditor::DETAILS;foreach(\App\Support\FacultyProfiles::NETWORKS as $key=>$definition)$labels[$key]=$definition[0]; @endphp
<dl>@foreach($labels as $key=>$label)@if(array_key_exists($key,$metadata))<div class="mb-3"><dt>{{ $label }}</dt><dd class="mb-0" dir="auto">{{ $metadata[$key]?:'غير مدخل / مخفي' }}</dd></div>@endif @endforeach</dl>
@foreach(['faculty_sections'=>'أقسام المحتوى','faculty_contacts'=>'روابط التواصل','faculty_research'=>'البحوث والمنشورات'] as $key=>$label)
@if(array_key_exists($key,$metadata))<h4 class="h6 mt-3">{{ $label }}</h4>@forelse(is_array($metadata[$key])?$metadata[$key]:[] as $row)<div class="border rounded p-3 mb-2">
<p><strong>{{ $loop->iteration }}. {{ $row['title_ar']??$row['label_ar']??(\App\Support\FacultyEditor::CONTACTS[$row['type']??''][0]??'عنصر') }}</strong> <span class="badge bg-secondary">{{ ($row['visible']??true)?'ظاهر':'مخفي' }}</span></p>
@if(!empty($row['title_en'])||!empty($row['label_en']))<p dir="auto">{{ $row['title_en']??$row['label_en'] }}</p>@endif
@if(!empty($row['url']))<p dir="ltr" style="overflow-wrap:anywhere">{{ $row['url'] }}</p>@endif
@if(!empty($row['body_ar']))<p dir="auto">{!! nl2br(e($row['body_ar'])) !!}</p>@endif @if(!empty($row['body_en']))<p dir="auto">{!! nl2br(e($row['body_en'])) !!}</p>@endif
@foreach(['journal'=>'المجلة','year'=>'السنة','doi'=>'DOI','indexing'=>'الفهرسة'] as $field=>$text)@if(!empty($row[$field]))<p><strong>{{ $text }}:</strong> <bdi>{{ $row[$field] }}</bdi></p>@endif @endforeach
</div>@empty<p class="text-muted">لا توجد عناصر.</p>@endforelse @endif
@endforeach
<details class="mt-3"><summary>عرض البيانات المحفوظة كاملة</summary><pre dir="auto">{{ json_encode($metadata,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre></details>
