@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',SEARCH_RESULT.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>SEARCH_RESULT,'eyebrow'=>$isEnglish?'SEARCH THE COLLEGE':'ابحث في موقع الكلية'])
<section class="meuc-section"><div class="meuc-container">
    <form class="meuc-site-search-form" action="{{ route('search_result') }}" method="get" role="search" aria-label="{{ $isEnglish?'Search college content':'البحث في محتوى الكلية' }}">
        <div><label for="results-query">{{ $isEnglish?'What are you looking for?':'عن ماذا تبحث؟' }}</label><input id="results-query" type="search" name="text_item" value="{{ $searchQuery }}" maxlength="150" required placeholder="{{ $isEnglish?'Name, topic or phrase…':'اسم، موضوع أو عبارة…' }}"></div>
        <div><label for="results-type">{{ $isEnglish?'Content type':'نوع المحتوى' }}</label><select id="results-type" name="type"><option value="">{{ $isEnglish?'All content':'جميع المحتويات' }}</option>@foreach(\App\Support\SiteSearch::TYPES as $key=>$label)<option value="{{ $key }}" @selected($searchType===$key)>{{ $label[$isEnglish?1:0] }}</option>@endforeach</select></div>
        <button class="meuc-button" type="submit"><i class="fas fa-search" aria-hidden="true"></i>{{ $isEnglish?'Search':'بحث' }}</button>
    </form>
    @if($searchQuery!=='')
    <p class="meuc-search-summary" role="status">{{ $isEnglish?'Results for':'نتائج البحث عن' }} <strong dir="auto">«{{ $searchQuery }}»</strong>: <strong>{{ $results->total() }}</strong></p>
    <nav class="meuc-search-types" aria-label="{{ $isEnglish?'Filter search results':'تصفية نتائج البحث' }}"><a class="{{ $searchType===''?'is-active':'' }}" href="{{ route('search_result',['text_item'=>$searchQuery]) }}" @if($searchType==='') aria-current="page" @endif>{{ $isEnglish?'All':'الكل' }} <b>{{ $searchTotal }}</b></a>@foreach(\App\Support\SiteSearch::TYPES as $key=>$label)@if(($searchCounts[$key]??0)>0)<a class="{{ $searchType===$key?'is-active':'' }}" href="{{ route('search_result',['text_item'=>$searchQuery,'type'=>$key]) }}" @if($searchType===$key) aria-current="page" @endif>{{ $label[$isEnglish?1:0] }} <b>{{ $searchCounts[$key] }}</b></a>@endif @endforeach</nav>
    @endif
    @if($results->isNotEmpty())<div class="meuc-search-results">@foreach($results as $result)<article class="meuc-search-result"><span class="meuc-search-result-kind">{{ \App\Support\SiteSearch::TYPES[$result['type']][$isEnglish?1:0] }}</span><h2><a href="{{ $result['url'] }}" dir="auto">{{ $result['title'] }}</a></h2>@if($result['excerpt']!=='')<p dir="auto">{{ $result['excerpt'] }}</p>@endif<a class="meuc-text-link" href="{{ $result['url'] }}">{{ $isEnglish?'View details':'عرض التفاصيل' }}</a></article>@endforeach</div><div class="meuc-pagination">{{ $results->links() }}</div>
    @else<div class="meuc-empty"><i class="fas fa-search" aria-hidden="true"></i><h2>{{ $searchQuery===''?($isEnglish?'Search the college website':'ابحث في موقع الكلية'):($isEnglish?'No matching results':'لا توجد نتائج مطابقة') }}</h2><p>{{ $searchQuery===''?($isEnglish?'Search news, departments, faculty, pages and documents.':'ابحث في الأخبار والأقسام والتدريسيين والصفحات والوثائق.'):($isEnglish?'Try fewer words or choose another content type.':'جرّب كلمات أقل أو اختَر نوع محتوى آخر.') }}</p></div>@endif
</div></section>
@endsection
