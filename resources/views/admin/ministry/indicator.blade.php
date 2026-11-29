<form id="indicator-{{ str_replace('.', '-', $indicator['code']) }}" action="{{ route('admin_ministry_evidence') }}" method="post" enctype="multipart/form-data" class="border rounded p-3 mb-3" style="scroll-margin-top:90px">
    @csrf<input type="hidden" name="indicator" value="{{ $indicator['code'] }}">
    <h3 class="h6">{{ $indicator['code'] }} — {{ $indicator['title'] }} <small>({{ $indicator['weight'] }})</small></h3>
    <div class="row">
        <div class="col-12 col-md-4 mb-2"><label for="state-{{ $indicator['code'] }}">حالة التحقق</label><select id="state-{{ $indicator['code'] }}" class="form-control" name="state">@foreach($states as $state=>$label)<option value="{{ $state }}" @selected(($entry->state ?? 'pending') === $state)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-12 col-md-8 mb-2"><label for="url-{{ $indicator['code'] }}">رابط الدليل</label><input class="form-control" type="url" dir="ltr" id="url-{{ $indicator['code'] }}" name="evidence_url" value="{{ $entry->evidence_url ?? '' }}"></div>
    </div>
    <label for="note-{{ $indicator['code'] }}">تفاصيل التنفيذ أو النقص أو التحقق</label><textarea class="form-control mb-2" id="note-{{ $indicator['code'] }}" name="note" rows="2">{{ $entry->note ?? '' }}</textarea>
    <label for="file-{{ $indicator['code'] }}">مستند إثبات خاص بالإدارة — PDF أو صورة حتى 5 ميغابايت</label><input id="file-{{ $indicator['code'] }}" name="private_document" type="file" accept="application/pdf,image/jpeg,image/png" class="form-control mb-2">
    @if($entry && $entry->private_document)<a href="{{ route('admin_ministry_private_document', $entry) }}" class="d-block mb-2">تنزيل مستند الإثبات الخاص</a>@endif
    <button class="btn btn-sm btn-primary" type="submit">حفظ حالة البند</button>
    @if($entry?->reviewed_at)<small class="text-muted">آخر مراجعة: {{ $entry->reviewed_at->format('Y-m-d H:i') }}</small>@endif
</form>
