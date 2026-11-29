@extends('front.layout.app')
@php $isEnglish=session('session_short_name',$global_short_name)==='en';$title=$definition[$isEnglish?1:0]; @endphp
@section('page_title',$title.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$title,'eyebrow'=>$isEnglish?'COLLEGE DIRECTORY':'دليل الكلية'])
<section class="meuc-section"><div class="meuc-container">
    @if($section==='alumni')<div class="meuc-resource-grid meuc-institution-actions"><a class="meuc-resource" href="{{ route('institution_feedback','alumni') }}"><i class="fas fa-user-graduate" aria-hidden="true"></i><span>{{ $isEnglish?'Graduate contact and feedback':'التواصل مع الخريجين والتغذية الراجعة' }}</span></a><a class="meuc-resource" href="{{ route('institution_feedback','employer') }}"><i class="fas fa-briefcase" aria-hidden="true"></i><span>{{ $isEnglish?'Employer survey':'استبيان أصحاب العمل' }}</span></a><a class="meuc-resource" href="{{ route('graduates') }}"><i class="fas fa-search" aria-hidden="true"></i><span>{{ $isEnglish?'Find a graduate':'البحث عن خريج' }}</span></a></div>@endif
    <form method="get" class="meuc-filter-form" role="search">
        <div class="meuc-filter-field meuc-filter-wide"><label for="institution-q">{{ $isEnglish?'Search this section':'ابحث في هذا القسم' }}</label><input id="institution-q" name="q" type="search" maxlength="150" value="{{ is_string(request('q'))?request('q'):'' }}"></div>
        @if($years->isNotEmpty())<div class="meuc-filter-field"><label for="institution-year">{{ $isEnglish?'Year':'السنة' }}</label><select id="institution-year" name="year"><option value="">{{ $isEnglish?'All years':'كل السنوات' }}</option>@foreach($years as $year)<option value="{{ $year }}" @selected(request('year')===$year)>{{ $year }}</option>@endforeach</select></div>@endif
        @if($departs->isNotEmpty())<div class="meuc-filter-field"><label for="institution-department">{{ $isEnglish?'Department':'القسم' }}</label><select id="institution-department" name="department"><option value="">{{ $isEnglish?'All departments':'كل الأقسام' }}</option>@foreach($departs as $depart)<option value="{{ $depart->id }}" @selected(is_string(request('department')) && request('department')===(string)$depart->id)>{{ $isEnglish?($depart->depart_title_en?:$depart->depart_title):$depart->depart_title }}</option>@endforeach</select></div>@endif
        <div class="meuc-filter-actions"><button class="meuc-button" type="submit">{{ $isEnglish?'Search':'بحث' }}</button><a class="meuc-text-link" href="{{ route('institution_section',$section) }}">{{ $isEnglish?'Reset':'إعادة الضبط' }}</a></div>
    </form>
    <p class="meuc-result-count">{{ $isEnglish?'Published resources':'المواد المنشورة' }}: <strong>{{ $items->total() }}</strong></p>
    <div class="meuc-institution-grid">
        @foreach($items as $item)
            <article class="meuc-institution-card">
                @if($item->image)<img class="meuc-resource-thumbnail" src="{{ asset($item->image) }}" alt="" loading="lazy">@endif
                <p class="meuc-eyebrow">{{ config('institution.kinds.'.$item->kind)[$isEnglish?1:0] }}</p>
                <h2><a href="{{ route('institution_resource',$item->slug) }}">{{ $isEnglish?$item->title_en:$item->title_ar }}</a></h2>
                @if($item->department)<p>{{ $isEnglish?($item->department->depart_title_en?:$item->department->depart_title):$item->department->depart_title }}</p>@endif
                @if($item->academic_year || $item->published_at)<p class="meuc-institution-meta"><bdi>{{ $item->academic_year }}</bdi> @if($item->published_at)<time datetime="{{ $item->published_at->format('Y-m-d') }}">{{ $item->published_at->format('Y-m-d') }}</time>@endif</p>@endif
                <p>{{ \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u',' ',strip_tags(html_entity_decode($isEnglish?$item->body_en:$item->body_ar,ENT_QUOTES,'UTF-8')))),180) }}</p>
                <a class="meuc-text-link" href="{{ route('institution_resource',$item->slug) }}">{{ $isEnglish?'View details':'عرض التفاصيل' }}</a>
            </article>
        @endforeach
    </div>
    @if($items->isEmpty())<div class="meuc-empty"><i class="fas fa-search" aria-hidden="true"></i><p>{{ $isEnglish?'No published resources match your selection.':'لا توجد مواد منشورة مطابقة للاختيار.' }}</p></div>@endif
    <div class="meuc-pagination">{{ $items->links() }}</div>
</div></section>
@endsection
