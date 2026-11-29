@php
    $sliderPath = \App\Support\CampusPhoto::path();
    $selectionFile = storage_path('app/meuc-home-slider.txt');
    if (is_readable($selectionFile)) {
        $selection = trim(file_get_contents($selectionFile));
        if (preg_match('/\Ameuc-home-[a-f0-9]{32}\.(?:jpg|png)\z/', $selection)
            && is_file(public_path('uploads/'.$selection))) {
            $sliderPath = 'uploads/'.$selection;
        }
    }
@endphp
<img src="{{ asset($sliderPath) }}" alt="صورة سلايدر الصفحة الرئيسية"@if($sliderPreview ?? false) style="max-width:100%;max-height:120px;width:auto;"@endif />
