@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en';$metrics=config('institution.metrics'); @endphp
@section('page_title',($isEnglish?'Annual statistics':'الإحصاءات السنوية').' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$isEnglish?'Annual statistics':'الإحصاءات السنوية','eyebrow'=>$isEnglish?'DOCUMENTED DATA AND ARCHIVES':'بيانات موثقة وأرشيف السنوات'])
<section class="meuc-section"><div class="meuc-container">
    @if($years->isNotEmpty())<form class="meuc-filter-form" method="get"><div class="meuc-filter-field"><label for="statistics-year">{{ $isEnglish?'Academic year':'العام الدراسي' }}</label><select name="year" id="statistics-year">@foreach($years as $value)<option value="{{ $value }}" @selected($year===$value)>{{ $value }}</option>@endforeach</select></div><button class="meuc-button" type="submit">{{ $isEnglish?'Show year':'عرض العام' }}</button></form>@endif
    @if($rows->isNotEmpty())
    <div class="meuc-data-table" tabindex="0" role="region" aria-label="{{ $isEnglish?'Annual statistics by department':'الإحصاءات السنوية حسب القسم' }}"><table><thead><tr><th>{{ $isEnglish?'Department':'القسم' }}</th>@foreach($metrics as $label)<th>{{ $label[$isEnglish?1:0] }}</th>@endforeach<th>{{ $isEnglish?'Students per faculty member':'الطلبة لكل تدريسي' }}</th></tr></thead><tbody>
    @foreach($rows as $row)<tr><td>{{ $row->department ? ($isEnglish?($row->department->depart_title_en?:$row->department->depart_title):$row->department->depart_title) : ($isEnglish?'Whole college':'الكلية بالكامل') }}</td>@foreach($metrics as $key=>$label)<td>{{ $row->{$key} ?? '—' }}</td>@endforeach<td>{{ $row->faculty > 0 && $row->students !== null ? number_format($row->students/$row->faculty,2) : '—' }}</td></tr>@endforeach
    </tbody></table></div>
    @if($rows->contains(fn($row)=>!empty($row->notes)))<div class="meuc-institution-grid">@foreach($rows as $row)@if($row->notes)<aside class="meuc-institution-card"><h2>{{ $row->department?->depart_title ?? ($isEnglish?'Whole college':'الكلية بالكامل') }}</h2><p>{{ $row->notes }}</p></aside>@endif @endforeach</div>@endif
    @else<div class="meuc-empty"><i class="fas fa-chart-bar" aria-hidden="true"></i><p>{{ $isEnglish?'No approved annual statistics have been published. Unavailable figures are not shown as zero.':'لم تُنشر إحصاءات سنوية معتمدة بعد. لا تُعرض الأرقام غير المتوفرة كأصفار.' }}</p></div>@endif
</div></section>
@endsection
