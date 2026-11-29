@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',graduates.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>graduates])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-resource-grid meuc-graduate-resources">
        <a class="meuc-resource" href="https://dm.ur.gov.iq/" target="_blank" rel="noopener"><i class="fas fa-shield-alt" aria-hidden="true"></i><span>{{ $isEnglish ? 'Electronic document verification' : 'منصة صحة الصدور الإلكترونية' }}</span></a>
        <a class="meuc-resource" href="https://forms.gle/9KR7YQYupGpkwrEo7" target="_blank" rel="noopener"><i class="fas fa-user-friends" aria-hidden="true"></i><span>{{ $isEnglish ? 'Graduate contact form' : 'استمارة التواصل مع الخريجين' }}</span></a>
        <a class="meuc-resource" href="https://forms.gle/69xRBWny6iJ1GEWt8" target="_blank" rel="noopener"><i class="fas fa-briefcase" aria-hidden="true"></i><span>{{ $isEnglish ? 'Employer feedback form' : 'استمارة بيان رأي أصحاب العمل' }}</span></a>
    </div>
    <div class="meuc-section-heading"><div><p class="meuc-eyebrow">{{ $isEnglish ? 'GRADUATE RECORDS' : 'سجل الخريجين' }}</p><h2>{{ $isEnglish ? 'Find a graduate' : 'البحث عن خريج' }}</h2></div></div>
    <form action="{{ url('/graduates') }}" method="get" class="meuc-filter-form">
        <div class="meuc-filter-field meuc-filter-wide"><label for="grad_name">{{ $isEnglish ? 'Name' : 'الاسم' }}</label><input type="search" name="grad_name" id="grad_name" value="{{ request('grad_name') }}" placeholder="{{ $isEnglish ? 'Search by name' : 'ابحث بالاسم' }}"></div>
        @foreach(['grad_depart'=>[$departments,'القسم','Department'],'study_type'=>[$study_types,'نوع الدراسة','Study type'],'trial'=>[$trials,'الدور','Trial'],'accept_year'=>[$years,'السنة','Year']] as $field=>$filter)
        <div class="meuc-filter-field"><label for="filter-{{ $field }}">{{ $filter[$isEnglish ? 2 : 1] }}</label><select name="{{ $field }}" id="filter-{{ $field }}"><option value="">{{ $isEnglish ? 'All' : 'الكل' }}</option>@foreach($filter[0] as $value)<option value="{{ $value }}" @if((string)request($field)===(string)$value) selected @endif>{{ \App\Support\GraduateDirectory::label($value,$isEnglish) }}</option>@endforeach</select></div>
        @endforeach
        <div class="meuc-filter-actions"><button class="meuc-button" type="submit">{{ $isEnglish ? 'Search' : 'بحث' }}</button>@if(request()->hasAny(['grad_name','grad_depart','study_type','trial','accept_year']))<a class="meuc-text-link" href="{{ url('/graduates') }}">{{ $isEnglish ? 'Reset filters' : 'إعادة تعيين' }}</a>@endif</div>
    </form>
    @if($graduates->total())<p class="meuc-result-count">{{ $isEnglish ? 'Results' : 'عدد النتائج' }}: <strong>{{ $graduates->total() }}</strong></p><div class="meuc-data-table" tabindex="0" role="region" aria-label="{{ $isEnglish ? 'Graduate search results' : 'نتائج البحث عن الخريجين' }}"><table><thead><tr><th>#</th><th>{{ $isEnglish ? 'Name' : 'الاسم' }}</th><th>{{ $isEnglish ? 'Department' : 'القسم' }}</th><th>{{ $isEnglish ? 'Study type' : 'الدراسة' }}</th><th>{{ $isEnglish ? 'Trial' : 'الدور' }}</th><th>{{ $isEnglish ? 'Graduation year' : 'سنة التخرج' }}</th></tr></thead><tbody>@foreach($graduates as $graduate)<tr><td>{{ $graduate->grad_id }}</td><td>{{ $graduate->grad_name }}</td><td>{{ \App\Support\GraduateDirectory::label($graduate->grad_depart,$isEnglish) }}</td><td>{{ \App\Support\GraduateDirectory::label($graduate->study_type,$isEnglish) }}</td><td>{{ \App\Support\GraduateDirectory::label($graduate->trial,$isEnglish) }}</td><td>{{ $graduate->accept_year }}</td></tr>@endforeach</tbody></table></div><div class="meuc-pagination">{{ $graduates->links() }}</div>
    @else<div class="meuc-empty"><i class="fas fa-user-graduate" aria-hidden="true"></i><p>{{ NO_POST_FOUND }}</p></div>@endif
</div></section>
@endsection
