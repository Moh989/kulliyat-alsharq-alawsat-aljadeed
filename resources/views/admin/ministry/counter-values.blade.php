@php $officialCounters = \App\Support\OfficialCounters::load(); @endphp
<section id="official-counter-values" class="border rounded p-3 mb-4" style="scroll-margin-top:90px">
    <h2 class="h5">قيم العدادات ومصدرها الرسمي</h2>
    <p class="text-muted">أرقام الواجهة كما نُشرت في المصدر. اترك الرقم غير المتوفر فارغاً، ولا تحدد السنة إلا إذا ذكرها المصدر. الإحصاءات السنوية التفصيلية تُدار من متطلبات الوزارة.</p>
    <form action="{{ route('admin_ministry_counters_save') }}" method="post">@csrf
        <div class="row">@foreach(\App\Support\HomeCounterVisibility::LABELS as $key=>$label)<div class="col-12 col-md-4 mb-3"><label for="counter-value-{{ $key }}">{{ $label }}</label><input id="counter-value-{{ $key }}" name="values[{{ $key }}]" type="number" min="0" class="form-control" value="{{ old('values.'.$key, $officialCounters[$key]['value'] ?? '') }}"></div>@endforeach</div>
        <div class="row"><div class="col-12 col-md-8 mb-3"><label for="counter-source">المصدر الرسمي *</label><input id="counter-source" name="source_url" type="url" dir="ltr" class="form-control" required value="{{ old('source_url', $officialCounters['students']['source_url'] ?? '') }}"></div><div class="col-12 col-md-4 mb-3"><label for="counter-year">السنة المعلنة (إن وُجدت)</label><input id="counter-year" name="reported_year" dir="ltr" class="form-control" value="{{ old('reported_year', $officialCounters['students']['reported_year'] ?? '') }}"></div></div>
        <label class="d-block mb-3"><input type="checkbox" name="reviewed" value="1" required> راجعت الأرقام في المصدر المذكور.</label><button class="btn btn-primary" type="submit">حفظ قيم العدادات</button>
    </form>
</section>
