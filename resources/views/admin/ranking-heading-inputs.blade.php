<div class="row">
    @foreach(['ar' => 'العربية', 'en' => 'الإنكليزية'] as $lang => $languageName)
        @php
            $inputKey = "meuc_ranking_titles.$lang.$headingKey";
            $value = old($inputKey, $meucRankingTitles[$lang][$headingKey] ?? '');
        @endphp
        <div class="col-12 col-lg-6 form-group mb-3">
            <label for="rank-title-{{ $lang }}-{{ $headingKey }}">{{ $headingLabel }} ({{ $languageName }})</label>
            <input type="text" class="form-control" maxlength="200" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}"
                   id="rank-title-{{ $lang }}-{{ $headingKey }}" name="meuc_ranking_titles[{{ $lang }}][{{ $headingKey }}]"
                   value="{{ is_string($value) ? $value : '' }}"
                   placeholder="{{ $lang === 'ar' ? $arabicPlaceholder : 'Current English site heading' }}">
            @error($inputKey)
                <div class="text-danger" role="alert">{{ $message }}</div>
            @enderror
        </div>
    @endforeach
</div>
