@php
    $name=$isEnglish?($member->title_en?:$member->title_ar):$member->title_ar;
    $departmentName=$member->department?($isEnglish?($member->department->depart_title_en?:$member->department->depart_title):$member->department->depart_title):null;
    $email=trim($member->metadata['official_email']??'');$email=filter_var($email,FILTER_VALIDATE_EMAIL)?$email:null;
@endphp
<article class="meuc-faculty-card{{ $email?' has-email':'' }}" data-faculty-card>
    <a class="meuc-faculty-card-main" href="{{ route('institution_resource',$member->slug) }}">
        <div class="meuc-faculty-portrait">
            @if($member->image)<img src="{{ asset($member->image) }}" width="520" height="560" alt="{{ $name }}" loading="lazy">@else<span class="meuc-faculty-placeholder" aria-hidden="true"><i class="fas fa-user-graduate"></i></span>@endif
            <span class="meuc-faculty-card-emblem" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span>
            @if($departmentName)<span class="meuc-faculty-department"><i class="fas fa-university" aria-hidden="true"></i>{{ $departmentName }}</span>@endif
        </div>
        <div class="meuc-faculty-card-copy"><h3>{{ $name }}</h3>
            @if(!$isEnglish&&$member->title_en&&$member->title_en!==$member->title_ar)<p class="meuc-faculty-name-en" lang="en" dir="auto">{{ $member->title_en }}</p>@endif
            @if(!empty($member->metadata['qualification']))<p class="meuc-faculty-rank">{{ $member->metadata['qualification'] }}</p>@endif
            <span class="meuc-faculty-card-link"><span>{{ $isEnglish?'View academic profile':'عرض الملف الأكاديمي' }}</span><i class="fas {{ $isEnglish?'fa-arrow-right':'fa-arrow-left' }}" aria-hidden="true"></i></span>
        </div>
    </a>
    @if($email)<a class="meuc-faculty-card-email" href="mailto:{{ $email }}" aria-label="{{ ($isEnglish?'Email ':'إرسال بريد إلى ').$name }}"><i class="far fa-envelope" aria-hidden="true"></i><span class="sr-only">{{ $email }}</span></a>@endif
</article>
