@php
    $previewUrl=route('institution_document',[$item->slug,'lang'=>$documentLanguage,'preview'=>1]);
    $downloadUrl=route('institution_document',[$item->slug,'lang'=>$documentLanguage]);
    $previewable=in_array($documentMime,\App\Support\ResourceDocuments::PREVIEW_MIMES,true);
    $isPdf=$documentMime==='application/pdf';
@endphp
<section class="meuc-organization-chart" aria-labelledby="organization-file-title">
    <div class="meuc-organization-toolbar">
        <div><span class="meuc-organization-language">{{ $isEnglish?'ENGLISH VERSION':'النسخة العربية' }}</span><h2 id="organization-file-title">{{ $isEnglish?'College organizational chart':'الهيكل التنظيمي للكلية' }}</h2></div>
        @if($documentPath)<div class="meuc-organization-actions">
            <a class="meuc-button meuc-organization-open" href="{{ $previewUrl }}" target="_blank" rel="noopener"><i class="fas fa-expand" aria-hidden="true"></i>{{ $isEnglish?'View full file':'عرض الملف بالكامل' }}<span class="sr-only">{{ $isEnglish?' (opens in a new tab)':' (يفتح في تبويب جديد)' }}</span></a>
            <a class="meuc-button meuc-organization-download" href="{{ $downloadUrl }}"><i class="fas fa-download" aria-hidden="true"></i>{{ $isEnglish?'Download file':'تحميل الملف' }}</a>
        </div>@endif
    </div>
    @if(!$documentPath)
        <div class="meuc-organization-empty"><i class="far fa-file-alt" aria-hidden="true"></i><p>{{ $isEnglish?'The English organizational chart is not available yet.':'ملف الهيكل التنظيمي بالعربية غير متوفر حالياً.' }}</p></div>
    @elseif($previewable)
        @if($isPdf)
            <div class="meuc-organization-pdf" data-organization-pdf data-url="{{ $previewUrl }}" data-language="{{ $documentLanguage }}" data-state="loading">
                <div class="meuc-organization-zoom" hidden>
                    <span>{{ $isEnglish?'Zoom':'التكبير' }}</span>
                    <button type="button" data-pdf-out aria-label="{{ $isEnglish?'Zoom out':'تصغير المخطط' }}" disabled><i class="fas fa-minus" aria-hidden="true"></i></button>
                    <output data-pdf-level aria-live="polite" dir="ltr">100%</output>
                    <button type="button" data-pdf-in aria-label="{{ $isEnglish?'Zoom in':'تكبير المخطط' }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
                    <button type="button" data-pdf-fit>{{ $isEnglish?'Fit to width':'ملاءمة العرض' }}</button>
                    <div class="meuc-organization-pages" hidden>
                        <button type="button" data-pdf-prev aria-label="{{ $isEnglish?'Previous page':'الصفحة السابقة' }}">{{ $isEnglish?'Previous':'السابق' }}</button>
                        <output data-pdf-page aria-live="polite" dir="ltr">1 / 1</output>
                        <button type="button" data-pdf-next aria-label="{{ $isEnglish?'Next page':'الصفحة التالية' }}">{{ $isEnglish?'Next':'التالي' }}</button>
                    </div>
                </div>
                <div class="meuc-organization-pdf-status" role="status">{{ $isEnglish?'Loading the organizational chart…':'جارٍ تحميل الهيكل التنظيمي…' }}</div>
                <div class="meuc-organization-viewport" tabindex="0" role="region" aria-label="{{ $isEnglish?'Organizational chart PDF, zoom and scroll to explore':'ملف الهيكل التنظيمي، كبّر ومرّر لاستعراض التفاصيل' }}" dir="ltr" hidden>
                    <canvas role="img" aria-label="{{ $isEnglish?'College organizational chart in English':'الهيكل التنظيمي للكلية باللغة العربية' }}"></canvas>
                </div>
                <noscript><p class="meuc-organization-hint">{{ $isEnglish?'Choose “View full file” to read the document.':'اضغط «عرض الملف بالكامل» لقراءة الوثيقة.' }}</p></noscript>
            </div>
            <p class="meuc-organization-hint">{{ $isEnglish?'Zoom in, then scroll within the chart to read the details. You can also open the full file in a new tab.':'كبّر المخطط ثم مرّر داخله لقراءة التفاصيل بوضوح. ويمكنك فتح الملف بالكامل في تبويب جديد.' }}</p>
        @else
            <div class="meuc-organization-image" data-organization-viewer>
                <div class="meuc-organization-zoom" hidden>
                    <span>{{ $isEnglish?'Zoom':'التكبير' }}</span>
                    <button type="button" data-chart-out aria-label="{{ $isEnglish?'Zoom out':'تصغير المخطط' }}" disabled><i class="fas fa-minus" aria-hidden="true"></i></button>
                    <output data-chart-level aria-live="polite" dir="ltr">100%</output>
                    <button type="button" data-chart-in aria-label="{{ $isEnglish?'Zoom in':'تكبير المخطط' }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
                    <button type="button" data-chart-fit>{{ $isEnglish?'Fit to width':'ملاءمة العرض' }}</button>
                </div>
                <div class="meuc-organization-viewport" tabindex="0" role="region" aria-label="{{ $isEnglish?'Organizational chart, scroll to explore':'الهيكل التنظيمي، مرّر لاستعراض المخطط' }}" dir="ltr">
                    <div class="meuc-organization-canvas"><a href="{{ $previewUrl }}" target="_blank" rel="noopener"><img src="{{ $previewUrl }}" alt="{{ $isEnglish?'College organizational chart in English':'الهيكل التنظيمي للكلية باللغة العربية' }}"></a></div>
                </div>
                <p class="meuc-organization-hint">{{ $isEnglish?'Zoom in, then scroll within the chart to read the details.':'كبّر المخطط ثم مرّر داخله لقراءة التفاصيل بوضوح.' }}</p>
            </div>
        @endif
    @else
        <p class="meuc-organization-hint">{{ $isEnglish?'Open or download the file using the buttons above.':'يمكنك فتح الملف أو تحميله من الأزرار أعلاه.' }}</p>
    @endif
</section>
