{{-- One study lecture: file type, title (to its page), lecturer and date, then view / download.
     $lecture comes from App\Support\Lectures::present(); $showLecturer hides the name on the lecturer's own profile. --}}
@php $slug = $lecture['item']->slug; $file = $lecture['file']; @endphp
<li class="meuc-lecture" data-lecture="{{ $slug }}">
    <span class="meuc-lecture-type" aria-hidden="true">{{ $file['type'] ?? '—' }}</span>
    <div class="meuc-lecture-body">
        <h3><a href="{{ route('institution_resource', $slug) }}" dir="auto">{{ $lecture['title'] }}</a></h3>
        <p class="meuc-lecture-meta">
            @if(($showLecturer ?? true) && $lecture['lecturer'] !== '')
                @if($lecture['profile'])<a href="{{ route('institution_resource', $lecture['profile']->slug) }}">{{ $lecture['lecturer'] }}</a>@else<span>{{ $lecture['lecturer'] }}</span>@endif
            @endif
            @if($lecture['date'])<time datetime="{{ $lecture['date']->format('Y-m-d') }}">{{ $lecture['date']->format('d / m / Y') }}</time>@endif
            @if($file)<span class="sr-only">{{ $isEnglish ? 'File type' : 'نوع الملف' }}: {{ $file['type'] }}</span>@endif
        </p>
    </div>
    <div class="meuc-lecture-actions">
        @if($file)
            @if($file['preview'])<a class="meuc-lecture-action" href="{{ route('institution_document', [$slug, 'preview' => 1]) }}" target="_blank" rel="noopener">{{ $isEnglish ? 'View' : 'عرض' }}<span class="sr-only"> {{ $lecture['title'] }} {{ $isEnglish ? '(opens in a new tab)' : '(يفتح في تبويب جديد)' }}</span></a>@endif
            <a class="meuc-lecture-action is-primary" href="{{ route('institution_document', $slug) }}" download><i class="fas fa-arrow-down" aria-hidden="true"></i>{{ $isEnglish ? 'Download' : 'تنزيل' }}<span class="sr-only"> {{ $lecture['title'] }}</span><bdi class="meuc-lecture-size">{{ $file['size'] }}</bdi></a>
        @else
            <span class="meuc-lecture-missing">{{ $isEnglish ? 'File not available yet' : 'الملف غير متوفر حالياً' }}</span>
        @endif
    </div>
</li>
