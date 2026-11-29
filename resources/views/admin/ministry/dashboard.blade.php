@extends('admin.layout.app')
@section('heading', 'متطلبات الوزارة وأدلة التحقق')
@section('button')
<a class="btn btn-primary" href="{{ route('admin_ministry_resources') }}">إدارة المحتوى المؤسسي</a>
@endsection
@section('main_content')
@php $states = ['pending'=>'بانتظار الإثبات','implemented'=>'منفّذ برمجياً','needs_content'=>'يحتاج محتوى معتمداً','hosting'=>'يتطلب تحقق الاستضافة أو المنصة','verified'=>'تحقّق منه المسؤول بدليل','not_applicable'=>'غير منطبق مع تعليل']; @endphp
<div class="section-body">
@include('admin.content.navigation')
    <div class="alert alert-info">هذه متابعة تنفيذ داخلية وفق ملفَي الوزارة المرفقين؛ ليست نتيجة تقييم رسمية. تحقق الجهة المقيمة من المحتوى والتشغيل والاعتماد والفهرسة يبقى مستقلاً عن جاهزية الكود. المجموع الأساسي في الاستمارة 1000، والنتيجة الأساسية تُقسم على 10، وتُسجل نقاط القوة الإضافية بصورة منفصلة.</div>
    <div class="row">
        @foreach([['البنود المؤكدة بدليل',$report['verified_count'].' / '.$report['indicator_count']],['المواد المنشورة',$report['published_count']],['المصادر المسجلة',$report['sources']],['الرسائل المتأخرة عن خمسة أيام عمل',$report['overdue_messages']]] as $summary)
        <div class="col-12 col-md-6 col-xl-3"><div class="card"><div class="card-body"><div>{{ $summary[0] }}</div><strong class="h3"><bdi>{{ $summary[1] }}</bdi></strong></div></div></div>
        @endforeach
    </div>
    <p>حالات المتابعة: @foreach(['implemented'=>'منفذ برمجياً','needs_content'=>'يحتاج محتوى معتمداً','hosting'=>'يتطلب تحقق الاستضافة أو المنصة'] as $state=>$label)<span class="badge bg-secondary me-2">{{ $label }}: {{ $report['evidence']->where('state',$state)->count() }}</span> @endforeach</p>
    <div class="card"><div class="card-body d-flex flex-wrap" style="gap:12px">
        <a class="btn btn-outline-primary" href="{{ route('admin_ministry_resources') }}">الأدلة والبرامج والمنشورات والمنصات</a>
        <a class="btn btn-outline-primary" href="{{ route('admin_ministry_statistics') }}">الإحصاءات السنوية</a>
        <a class="btn btn-outline-primary" href="{{ route('admin_ministry_feedback') }}">التواصل والخريجون وأصحاب العمل</a>
        <a class="btn btn-outline-primary" href="{{ route('admin_top_student_show') }}">الطلبة الأوائل</a>
        <a class="btn btn-outline-primary" href="{{ route('institution_directory') }}" target="_blank" rel="noopener">معاينة الدليل العام</a>
    </div></div>
    <div class="card"><div class="card-body">
        <p>آخر خبر منشور: {{ $report['news_age_days'] === null ? 'لا يوجد' : 'منذ '.$report['news_age_days'].' يوم' }}. المطلوب تحديث الأخبار خلال خمسة أيام، والخطط شهرياً.</p>
        <p>البريد: {{ $report['mail_ready'] ? 'ناقل بريد فعلي مضبوط؛ يلزم اختبار الاستلام' : 'البيئة المحلية تسجل الرسائل؛ إرسال البريد الفعلي وتأكيد استلامه يحتاجان SMTP معتمداً عند النشر' }}.</p>
        <p class="mb-0">الإحصاءات المنشورة: {{ $report['statistic_years']->implode('، ') ?: 'لا توجد سنوات موثقة منشورة بعد' }}. لا تُستبدل القيم غير المتوفرة بأصفار ولا تُعتمد الأرقام المتحركة دليلاً سنوياً.</p>
    </div></div>
    @foreach($report['rubric']['groups'] as $group)
    <details class="card mb-3" @if($loop->first) open @endif>
        <summary class="card-header" style="cursor:pointer"><h2 class="h5 mb-0">{{ $group['id'] }}. {{ $group['title'] }} <small class="text-muted">وزن المتطلب {{ $group['weight'] }} — دليل الشرح، ص {{ $group['guide_page'] }}</small></h2></summary>
        <div class="card-body">
            @foreach($group['indicators'] as $indicator)
                @include('admin.ministry.indicator', ['entry' => $report['evidence']->get($indicator['code'])])
            @endforeach
        </div>
    </details>
    @endforeach
    <details class="card"><summary class="card-header" style="cursor:pointer"><h2 class="h5 mb-0">نقاط القوة الإضافية — 100 نقطة مستقلة</h2></summary><div class="card-body">
        @foreach($report['rubric']['bonus'] as $indicator)@include('admin.ministry.indicator', ['entry' => $report['evidence']->get($indicator['code'])])@endforeach
    </div></details>
</div>
@endsection
