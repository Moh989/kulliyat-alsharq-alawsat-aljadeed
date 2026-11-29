@php
    $counterSettings = \App\Support\HomeCounterVisibility::load();
@endphp
<form id="home-counter-settings" action="{{ route('admin_home_counter_visibility') }}" method="post" class="mb-4">
    @csrf
    <fieldset>
        <legend class="h5">عدّادات الصفحة الرئيسية</legend>
        <div class="form-group mb-3">
            <label for="home-counters-enabled">ظهور قسم العدّادات</label>
            <select class="form-control" id="home-counters-enabled" name="home_counters_enabled">
                <option value="1" @if($counterSettings['enabled']) selected @endif>عرض</option>
                <option value="0" @if(!$counterSettings['enabled']) selected @endif>إخفاء</option>
            </select>
        </div>
        <fieldset class="mb-3">
            <legend class="h6">العدّادات التي تظهر عند عرض القسم</legend>
            <div class="row">
                @foreach(\App\Support\HomeCounterVisibility::LABELS as $key => $label)
                    <div class="col-12 col-sm-6 col-lg-4 mb-2">
                        <label for="home-counter-{{ $key }}">
                            <input type="checkbox" id="home-counter-{{ $key }}"
                                   name="home_counters_visible[]" value="{{ $key }}"
                                   @if(in_array($key, $counterSettings['visible'], true)) checked @endif>
                            {{ $label }}
                        </label>
                    </div>
                @endforeach
            </div>
        </fieldset>
        <button type="submit" class="btn btn-primary">حفظ ظهور العدّادات</button>
        @if(session('home_counters_saved'))
            <span class="mx-2 text-success" role="status">تم حفظ إعدادات ظهور العدّادات.</span>
        @endif
    </fieldset>
</form>
