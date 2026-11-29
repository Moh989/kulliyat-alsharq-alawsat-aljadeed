<div data-orderable class="meuc-layout-list">
@foreach($rows as $key=>$row)
@php
$titleAr=$isHome?$row['title_ar']:$row[0];$titleEn=$isHome?$row['title_en']:$row[1];
$enabled=$isHome?$row['enabled']:$row['enabled'];$position=$row['order'];
@endphp
<article class="meuc-layout-row" data-order-row>
<div class="meuc-layout-row-heading"><strong>{{ $titleAr }}</strong><div class="meuc-order-buttons"><button class="btn btn-light" type="button" data-move-block="up" aria-label="رفع {{ $titleAr }}">↑</button><button class="btn btn-light" type="button" data-move-block="down" aria-label="تنزيل {{ $titleAr }}">↓</button></div></div>
<input type="hidden" data-block-order name="blocks[{{ $key }}][order]" value="{{ old('blocks.'.$key.'.order',$position) }}">
<label class="meuc-checkbox"><input type="hidden" name="blocks[{{ $key }}][enabled]" value="0"><input type="checkbox" name="blocks[{{ $key }}][enabled]" value="1" @checked(old('blocks.'.$key.'.enabled',$enabled))> {{ $isHome?'إظهار هذا القسم في الرئيسية':'إظهار هذا الباب في الدليل وقوائم الموقع' }}</label>
@if($isHome && in_array($key,['hero','counters']))
<input type="hidden" name="blocks[{{ $key }}][title_ar]" value="{{ $titleAr }}"><input type="hidden" name="blocks[{{ $key }}][title_en]" value="{{ $titleEn }}">
<p class="text-muted mb-0">{{ $key==='hero'?'صور السلايدر ونصوصه وتأثيراته من استوديو السلايدر.':'القيم ومصدر الأرقام وخيارات كل عداد من إعدادات العدادات.' }}</p>
@else
<div class="row"><div class="col-md-6 mb-2"><label for="layout-{{ $key }}-ar">العنوان بالعربية</label><input id="layout-{{ $key }}-ar" class="form-control" name="blocks[{{ $key }}][title_ar]" maxlength="200" required value="{{ old('blocks.'.$key.'.title_ar',$titleAr) }}"></div><div class="col-md-6 mb-2"><label for="layout-{{ $key }}-en">العنوان بالإنكليزية</label><input id="layout-{{ $key }}-en" class="form-control" name="blocks[{{ $key }}][title_en]" dir="ltr" maxlength="200" required value="{{ old('blocks.'.$key.'.title_en',$titleEn) }}"></div></div>
@if($isHome)<div class="row"><div class="col-md-6"><label for="eyebrow-{{ $key }}-ar">العبارة الصغيرة فوق العنوان</label><input id="eyebrow-{{ $key }}-ar" class="form-control" name="blocks[{{ $key }}][eyebrow_ar]" maxlength="200" value="{{ old('blocks.'.$key.'.eyebrow_ar',$row['eyebrow_ar']) }}"></div><div class="col-md-6"><label for="eyebrow-{{ $key }}-en">العبارة بالإنكليزية</label><input id="eyebrow-{{ $key }}-en" class="form-control" name="blocks[{{ $key }}][eyebrow_en]" dir="ltr" maxlength="200" value="{{ old('blocks.'.$key.'.eyebrow_en',$row['eyebrow_en']) }}"></div></div>@endif
@endif
</article>
@endforeach
</div>
