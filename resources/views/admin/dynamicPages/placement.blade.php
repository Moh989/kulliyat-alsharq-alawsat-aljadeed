@php
    $selectedLocation = old('page_location', isset($page_single) ? $page_single->page_location : array_key_first($locations));
    $selectedDepartment = old('depart_id', $page_single->depart_id ?? (in_array(auth('admin')->user()->user_type,['depart','publisher'],true) ? auth('admin')->user()->depart_id : ''));
@endphp
<fieldset class="border rounded p-3 mb-4" data-page-placement>
    <legend class="h5 w-auto px-2">موقع الصفحة وتبعيتها</legend>
    <div class="form-group mb-3">
        <label for="page-location">موقع الصفحة *</label>
        <select id="page-location" name="page_location" class="form-control" required data-placement-location>
            @if(!isset($locations[$selectedLocation]))<option value="" selected disabled>أعد اختيار موقع الصفحة</option>@endif
            @foreach($locations as $key => $label)
                <option value="{{ $key }}" @selected($selectedLocation === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('page_location')<div class="text-danger" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="form-group mb-3" data-placement-department @if($selectedLocation === 'home') hidden @endif>
        <label for="page-department">القسم التابع له *</label>
        <select id="page-department" name="depart_id" class="form-control" data-placement-select @disabled($selectedLocation === 'home') @required($selectedLocation !== 'home')>
            <option value="">اختر القسم</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}" data-category="{{ $department->depart_category }}" @selected((string) $selectedDepartment === (string) $department->id)>{{ $department->depart_title }}</option>
            @endforeach
        </select>
        @error('depart_id')<div class="text-danger" role="alert">{{ $message }}</div>@enderror
    </div>
    <p class="text-muted mb-0">الرئيسية بدون قسم. عند اختيار قسم إداري أو أكاديمي، تتبع الصفحة القسم المحدد ويظهر رابطها داخله عند تفعيل العرض أدناه.</p>
</fieldset>
