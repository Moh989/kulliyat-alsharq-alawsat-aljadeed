{{-- Administrative department guide: its dynamic pages (order and labels from the admin link editor),
     linked resources and uploaded files, as one numbered index beside a navy title panel.
     Six or more items split into two columns that read downwards; .is-column-start marks the top of the second. --}}
@php
    $guideItems = collect();
    foreach ($links_data as $link) {
        $guideItems->push(['url' => route('page_detail', $link->id), 'title' => $link->navigation_label ?: ($isEnglish ? ($link->page_title_en ?: $link->page_title) : $link->page_title), 'file' => null]);
    }
    foreach ($departmentResources as $resource) {
        $guideItems->push(['url' => route('institution_resource', $resource->slug), 'title' => $isEnglish ? ($resource->title_en ?: $resource->title_ar) : $resource->title_ar, 'file' => null]);
    }
    foreach ($upload_center_data as $file) {
        $extension = strtoupper(pathinfo((string) $file->file_upload, PATHINFO_EXTENSION));
        $guideItems->push(['url' => asset('uploads/'.$file->file_upload), 'title' => $isEnglish ? ($file->file_title_en ?: $file->file_title) : $file->file_title, 'file' => $extension ?: ($isEnglish ? 'FILE' : 'ملف')]);
    }
    $guideTotal = $guideItems->count();
    $guideCompact = $guideTotal <= 2;
    $guideRows = (int) ceil($guideTotal / 2);
    $onlyPages = $guideItems->every(fn ($item) => $item['file'] === null);
    // Arabic counted-noun forms: 3–10 take the plural, 11 and above the singular.
    $guideCountLabel = $isEnglish
        ? ($onlyPages ? 'pages' : 'pages and files')
        : ($onlyPages ? ($guideTotal <= 10 ? 'صفحات' : 'صفحة') : ($guideTotal <= 10 ? 'صفحات وملفات' : 'صفحة وملفاً'));
@endphp
<section class="meuc-section meuc-paper" id="department-guide" aria-labelledby="department-guide-title">
    <div class="meuc-container">
        <div class="meuc-dept-guide {{ $guideCompact ? 'is-compact' : '' }}">
            <div class="meuc-dept-guide-head">
                <div>
                    <p class="meuc-dept-guide-kicker">{{ $isEnglish ? 'College administration' : 'تشكيلات الكلية' }}</p>
                    <h2 id="department-guide-title">{{ $isEnglish ? $departTitle.' guide' : 'دليل '.$departTitle }}</h2>
                </div>
                @unless($guideCompact)
                <p class="meuc-dept-guide-count"><strong>{{ $guideTotal }}</strong><span>{{ $guideCountLabel }}</span></p>
                @endunless
            </div>
            <ol class="meuc-dept-index {{ $guideTotal >= 6 ? 'is-split' : '' }}" style="--rows: {{ $guideRows }}">
                @foreach($guideItems as $item)
                <li @class(['is-column-start' => $loop->iteration === $guideRows + 1 && $guideTotal >= 6])>
                    <a class="meuc-dept-link" href="{{ $item['url'] }}" @if($item['file']) target="_blank" rel="noopener" @endif>
                        <span class="meuc-dept-link-no" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="meuc-dept-link-title">{{ $item['title'] }}</span>
                        @if($item['file'])
                        <span class="meuc-dept-link-tag">{{ $item['file'] }}</span>
                        <span class="sr-only">{{ $isEnglish ? '(opens in a new tab)' : '(يفتح في تبويب جديد)' }}</span>
                        @else
                        <i class="fas fa-arrow-left meuc-dept-link-go" aria-hidden="true"></i>
                        @endif
                    </a>
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
