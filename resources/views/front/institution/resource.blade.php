@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en';$title=$isEnglish?$item->title_en:$item->title_ar;$body=$isEnglish?$item->body_en:$item->body_ar; @endphp
@section('page_title',$title.' | '.$global_web_name)
@section('meta_description',\Illuminate\Support\Str::limit(trim(strip_tags($body)),180))
@section('main_content')
@include('front.partials.page-heading',['title'=>$title,'eyebrow'=>config('institution.kinds.'.$item->kind)[$isEnglish?1:0]])
<section class="meuc-section"><div class="meuc-container meuc-institution-detail {{ $isOrganization?'meuc-organization-detail':'' }}">
    @if($lecture)
    <dl class="meuc-institution-facts meuc-lecture-facts">
        @if($lecture['lecturer'] !== '')<div><dt>{{ $isEnglish?'Lecturer':'التدريسي' }}</dt><dd>@if($lecture['profile'])<a href="{{ route('institution_resource',$lecture['profile']->slug) }}">{{ $lecture['lecturer'] }}</a>@else{{ $lecture['lecturer'] }}@endif</dd></div>@endif
        @if($lecture['department'])<div><dt>{{ $isEnglish?'Department':'القسم' }}</dt><dd>{{ $lecture['department'] }}</dd></div>@endif
        @if($lecture['date'])<div><dt>{{ $isEnglish?'Added on':'تاريخ الإضافة' }}</dt><dd><time datetime="{{ $lecture['date']->format('Y-m-d') }}">{{ $lecture['date']->format('d / m / Y') }}</time></dd></div>@endif
        @if($lecture['file'])<div><dt>{{ $isEnglish?'File':'الملف' }}</dt><dd><bdi>{{ $lecture['file']['type'] }} · {{ $lecture['file']['size'] }}</bdi></dd></div>@endif
    </dl>
    <div class="meuc-rich-text">{!! $body !!}</div>
    <div class="meuc-institution-actions">
        @if($lecture['file'] && $lecture['file']['preview'])<a class="meuc-button" href="{{ route('institution_document',[$item->slug,'preview'=>1]) }}" target="_blank" rel="noopener"><i class="fas fa-book-open" aria-hidden="true"></i>{{ $isEnglish?'Open the lecture':'عرض المحاضرة' }}</a>@endif
        @if($lecture['file'])<a class="meuc-button {{ $lecture['file']['preview']?'meuc-button-quiet':'' }}" href="{{ route('institution_document',$item->slug) }}" download><i class="fas fa-file-download" aria-hidden="true"></i>{{ $isEnglish?'Download':'تنزيل الملف' }}</a>@endif
        @unless($lecture['file'])<p class="meuc-lecture-missing" role="status">{{ $isEnglish?'The lecture file is currently unavailable.':'ملف المحاضرة غير متوفر حالياً.' }}</p>@endunless
        <a class="meuc-text-link" href="{{ route('institution_section','lectures') }}">{{ $isEnglish?'All study lectures':'جميع المحاضرات الدراسية' }}</a>
    </div>
    @else
    @if($item->published_at || $item->academic_year)<p class="meuc-institution-meta">@if($item->published_at)<time datetime="{{ $item->published_at->format('Y-m-d') }}">{{ $isEnglish?'Publication date:':'تاريخ النشر:' }} {{ $item->published_at->format('Y-m-d') }}</time>@endif <bdi>{{ $item->academic_year }}</bdi></p>@endif
    @if($item->department)<p>{{ $isEnglish?($item->department->depart_title_en?:$item->department->depart_title):$item->department->depart_title }}</p>@endif
    @if($item->image&&!$isOrganization)<img class="meuc-resource-cover" src="{{ asset($item->image) }}" alt="{{ $title }}" loading="lazy">@endif
    <div class="meuc-rich-text">{!! $body !!}</div>
    @if($isOrganization)@include('front.institution.organization-viewer')@endif
    @if($item->metadata)<dl class="meuc-institution-facts">@foreach(\App\Support\InstitutionCatalog::metadataFields() as $key=>$label)@if(isset($item->metadata[$key]) && is_scalar($item->metadata[$key]))<div><dt>{{ $label[$isEnglish?1:0] }}</dt><dd>@if($key==='official_email')<a href="mailto:{{ $item->metadata[$key] }}">{{ $item->metadata[$key] }}</a>@else{{ $item->metadata[$key] }}@endif</dd></div>@endif
@endforeach</dl>@endif
    <div class="meuc-institution-actions">
        @if(!$isOrganization&&$documentPath)<a class="meuc-button" href="{{ route('institution_document',[$item->slug,'lang'=>$documentLanguage]) }}"><i class="fas fa-file-download" aria-hidden="true"></i>{{ $isEnglish?'Download document':'تنزيل الوثيقة' }}</a>@endif
        @if($item->external_url)<a class="meuc-button meuc-button-light" href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer">{{ $isEnglish?'Open link':'فتح الرابط' }}<i class="fas fa-external-link-alt" aria-hidden="true"></i></a>@endif
    </div>
    @endif
</div></section>
@endsection
