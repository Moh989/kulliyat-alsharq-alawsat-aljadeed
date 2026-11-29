@if($homeDeparts->isNotEmpty())
    @php
        // Department explorer: a dark stage. Desktop (JS): a tab rail beside one large panel.
        // Phones, tablets and no-JS: the same panels as a swipeable row of cards.
        $departCount = $homeDeparts->count();
        $departTotal = str_pad($departCount,2,'0',STR_PAD_LEFT);
        $departCountLabel = $isEnglish
            ? ($departCount === 1 ? 'Academic department' : 'Academic departments')
            : ($departCount === 1 ? 'قسم أكاديمي' : ($departCount === 2 ? 'قسمان أكاديميان' : ($departCount <= 10 ? 'أقسام أكاديمية' : 'قسمًا أكاديميًا')));
        $departItems = $homeDeparts->map(function ($entry, $index) use ($isEnglish) {
            $depart = $entry->model;
            $name = $isEnglish ? ($depart->depart_title_en ?: $depart->depart_title) : $depart->depart_title;
            $alt = $isEnglish ? ($depart->depart_title_en ? $depart->depart_title : null) : $depart->depart_title_en;
            $alt = $alt && trim($alt) !== trim($name) ? trim($alt) : null;
            // Block tags become spaces first, so paragraphs do not run together once the HTML is stripped.
            $mission = preg_replace('~<(?:br|/?(?:p|div|h[1-6]|li|ul|ol|tr|td|th|blockquote|section|article))\b[^>]*>~i', ' ', (string) ($isEnglish ? $depart->page_mission_en : $depart->page_mission));
            $mission = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($mission), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            return (object) ['model' => $depart, 'home' => $entry->home, 'id' => $depart->id, 'name' => $name, 'alt' => $alt, 'number' => str_pad($index + 1, 2, '0', STR_PAD_LEFT),
                'excerpt' => $mission !== '' ? \Illuminate\Support\Str::limit($mission, 230) : null];
        });
    @endphp
    <section id="academic-departments" class="meuc-section meuc-dx" aria-labelledby="academic-departments-title" data-dx>
        <div class="meuc-container">
            <div class="meuc-section-heading meuc-dx-heading">
                <div>
                    <p class="meuc-eyebrow">{{ $isEnglish ? 'YOUR NEXT CHAPTER' : 'طموحك يبدأ باختيارك' }}</p>
                    <h2 id="academic-departments-title">{{ EDU_DPT }}</h2>
                    <p class="meuc-section-lead">{{ $isEnglish ? 'Academic programmes that combine knowledge with practice and open a clear path to the job market.' : 'برامج أكاديمية تجمع المعرفة والتطبيق، وتفتح أمامك طريقًا واضحًا نحو سوق العمل.' }}</p>
                </div>
                <div class="meuc-dx-summary">
                    <p class="meuc-dx-count"><strong>{{ $departTotal }}</strong><span>{{ $departCountLabel }}</span></p>
                    <a class="meuc-text-link" href="{{ route('sitemap_page') }}">{{ $isEnglish ? 'Explore the college' : 'تصفّح الكلية' }}</a>
                </div>
            </div>

            <div class="meuc-dx-body">
                <div class="meuc-dx-rail" role="tablist" aria-orientation="vertical" aria-label="{{ EDU_DPT }}" hidden>
                    @foreach($departItems as $item)
                    <button type="button" class="meuc-dx-tab" role="tab" id="dx-tab-{{ $item->id }}" aria-controls="dx-panel-{{ $item->id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}" data-dx-tab>
                        <span class="meuc-dx-tab-num" aria-hidden="true">{{ $item->number }}</span>
                        <span class="meuc-dx-tab-name">{{ $item->name }}</span>
                        <span class="meuc-dx-tab-arrow" aria-hidden="true"></span>
                    </button>
                    @endforeach
                </div>

                <div class="meuc-dx-stage" data-dx-track>
                    @foreach($departItems as $item)
                    <article class="meuc-dx-panel{{ $loop->first ? ' is-active' : '' }}{{ $item->home['image'] ? ' has-photo' : '' }}" id="dx-panel-{{ $item->id }}" aria-labelledby="dx-name-{{ $item->id }}" data-dx-panel @if($item->home['image']) style="--dx-x: {{ $item->home['focal_x'] }}%; --dx-y: {{ $item->home['focal_y'] }}%; --dx-shade: {{ $item->home['overlay'] / 100 }};" @endif>
                        @if($item->home['image'])
                        <img class="meuc-dx-photo" src="{{ asset($item->home['image_small']) }}" srcset="{{ asset($item->home['image_small']) }} 800w, {{ asset($item->home['image']) }} 1400w" sizes="(min-width: 1280px) 760px, (min-width: 992px) 60vw, (min-width: 768px) 58vw, 86vw" alt="" loading="lazy" decoding="async">
                        <span class="meuc-dx-shade" aria-hidden="true"></span>
                        @endif
                        <span class="meuc-dx-art" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$item->model])</span>
                        <div class="meuc-dx-panel-top">
                            <span class="meuc-dx-icon" aria-hidden="true">@include('front.partials.depart-icon',['depart'=>$item->model])</span>
                            <span class="meuc-dx-index" aria-hidden="true"><b>{{ $item->number }}</b> / {{ $departTotal }}</span>
                        </div>
                        <div class="meuc-dx-panel-body">
                            @if($item->alt)<p class="meuc-dx-alt" lang="{{ $isEnglish ? 'ar' : 'en' }}" dir="{{ $isEnglish ? 'rtl' : 'ltr' }}">{{ $item->alt }}</p>@endif
                            <h3 id="dx-name-{{ $item->id }}">{{ $item->name }}</h3>
                            @if($item->excerpt)<p class="meuc-dx-excerpt">{{ $item->excerpt }}</p>@endif
                            <div class="meuc-dx-actions">
                                <a class="meuc-button meuc-button-gold" href="{{ route('departs',$item->id) }}">{{ $isEnglish ? 'Discover the department' : 'تعرّف على القسم' }}<span class="sr-only">: {{ $item->name }}</span><i class="fas {{ $isEnglish ? 'fa-arrow-right' : 'fa-arrow-left' }}" aria-hidden="true"></i></a>
                                <a class="meuc-dx-secondary" href="{{ route('sis',$item->id) }}"><i class="fas fa-user-graduate" aria-hidden="true"></i>{{ $isEnglish ? 'Student portal' : 'بوابة الطلبة' }}<span class="sr-only">: {{ $item->name }}</span></a>
                            </div>
                        </div>
                    </article>
                    @endforeach
                </div>

                <div class="meuc-dx-nav" hidden>
                    <div class="meuc-dx-progress" aria-hidden="true"><span data-dx-bar></span></div>
                    <p class="meuc-dx-counter" aria-live="polite"><b data-dx-current>01</b> / {{ $departTotal }}</p>
                    <div class="meuc-dx-arrows">
                        <button type="button" data-dx-prev aria-label="{{ $isEnglish ? 'Previous department' : 'القسم السابق' }}"><i class="fas {{ $isEnglish ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i></button>
                        <button type="button" data-dx-next aria-label="{{ $isEnglish ? 'Next department' : 'القسم التالي' }}"><i class="fas {{ $isEnglish ? 'fa-arrow-right' : 'fa-arrow-left' }}" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif
