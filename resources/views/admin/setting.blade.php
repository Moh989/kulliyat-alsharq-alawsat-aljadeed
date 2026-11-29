@extends('admin.layout.app')

@section('heading', 'اعدادات الموقع')

@section('main_content')
<div class="section-body">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                   
                    
                    <div class="alert alert-light border mb-4"><strong>السلايدر له صفحة مستقلة الآن.</strong>
                        <a class="btn btn-sm btn-primary mr-3" href="{{ route('admin_home_slider') }}">فتح استوديو السلايدر</a></div>
                    @include('admin.home-page-video-form')
                    @include('admin.campus-photo-form')
                    @include('admin.ministry.counter-values')
                    @include('admin.home-counter-visibility')
                    <form action="{{ route('admin_setting_update') }}" method="post" enctype="multipart/form-data">

                        @csrf

                        <div class="row">
                            <div class="col-xl-3 col-lg-3 col-md-4 col-sm-12">
                                <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                                    <a class="nav-link active" id="v-1-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-1" role="tab" aria-controls="v-1" aria-selected="true">
                                        الصفحة االرئيسية
                                    </a>
                                    <a class="nav-link" id="v-2-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-2" role="tab" aria-controls="v-2" aria-selected="false">
                                        الشعار و Favicon
                                    </a>
                                    <a class="nav-link" id="v-3-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-3" role="tab" aria-controls="v-3" aria-selected="false">
                                        شريط االمعلومات
                                    </a>
                                    <a class="nav-link" id="v-6-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-6" role="tab" aria-controls="v-6" aria-selected="false">
                                        الاحصائيات  و التصنيفات
                                    </a>
                                    <a class="nav-link" id="v-4-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-4" role="tab" aria-controls="v-4" aria-selected="false">
                                        الوان الموقع
                                    </a>
                                    <a class="nav-link" id="v-5-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-5" role="tab" aria-controls="v-5" aria-selected="false">
                                        Google Analytic
                                    </a>
                                    {{-- <a class="nav-link" id="v-6-tab" data-bs-toggle="pill" type="button" data-bs-target="#v-6" role="tab" aria-controls="v-6" aria-selected="false">
                                        Disqus Comment
                                    </a> --}}
                                </div>
                            </div>
                            <div class="col-xl-9 col-lg-9 col-md-8 col-sm-12">
                                <div class="tab-content" id="v-pills-tabContent">
                                    <div class="pt_0 tab-pane fade show active" id="v-1" role="tabpanel" aria-labelledby="v-1-tab">
                                        <!-- Home Page Start -->
                                        <div class="form-group mb-3">
                                            <label>عدد الاخبار الظاهرة في شريط الاخبار *</label>
                                            <input type="text" name="news_ticker_total" class="form-control" value="{{ $setting_data->news_ticker_total }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>حالة ظهور شريط الاخبار</label>
                                            <select name="news_ticker_status" class="form-control">
                                                <option value="Show" @if($setting_data->news_ticker_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->news_ticker_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>عدد المقاطع في مكتبة الفيديو على الرئيسية</label>
                                            <input type="hidden" name="video_total" value="5">
                                            <p class="form-text text-muted">تعرض الرئيسية آخر 5 فيديوهات منشورة باللغة المختارة. تبقى بقية المقاطع متاحة في مكتبة الفيديو.</p>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>حالة ظهور مكتبة الفيديو</label>
                                            <select name="video_status" class="form-control">
                                                <option value="Show" @if($setting_data->video_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->video_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label>نبذة عن الكلية في الرئيسية — عربي</label>
                                            <textarea name="home_mission" class="form-control snote" cols="30" rows="10">{{ $setting_data->home_mission }}</textarea>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label>نبذة عن الكلية في الرئيسية — English</label>
                                            <textarea name="home_mission_en" class="form-control snote_en" cols="30" rows="10">{{ $setting_data->home_mission_en }}</textarea>
                                        </div>
                                        <!-- Home Page End -->
                                    </div>

                                    <div class="pt_0 tab-pane fade" id="v-2" role="tabpanel" aria-labelledby="v-2-tab">
                                        <!-- Logo and Facivon Start -->
                                        <div class="d-flex flex-row align-items-center justify-content-around ">
                                            <div class="form-group mb-3">
                                                <label>الشعار الحالي</label>
                                                <div>
                                                    <img src="{{ asset('uploads/'.$setting_data->logo) }}" alt="" style="height:80px;">
                                                </div>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label>تغيير الشعار</label>
                                                <div>
                                                    <input type="file" name="logo">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-row align-items-center justify-content-around ">
                                            <div class="form-group mb-3 ">
                                                <label>الحالي Favicon</label>
                                                <div>
                                                    <img src="{{ asset('uploads/'.$setting_data->favicon) }}" alt="" style="height:30px;">
                                                </div>
                                            </div>
                                            <div class="form-group mb-3 ">
                                                <label>تغيير Favicon</label>
                                                <div>
                                                    <input type="file" name="favicon">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Logo and Facivon End -->
                                    </div>


                                    <div class="pt_0 tab-pane fade" id="v-3" role="tabpanel" aria-labelledby="v-3-tab">
                                        <!-- Top Bar Start -->
                                        <div class="form-group mb-3">
                                            <label>حالة عرض شريط المعلومات</label>
                                            <select name="top_bar_status" class="form-control">
                                                <option value="Show" @if($setting_data->top_bar_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->top_bar_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>عنوان البريد الالكتروني *</label>
                                            <input type="text" name="top_bar_email" class="form-control" value="{{ $setting_data->top_bar_email }}">
                                        </div>


                                        <div class="form-group mb-3">
                                            <label>حالة عرض عنوان البريد الالكتروني</label>
                                            <select name="top_bar_email_status" class="form-control">
                                                <option value="Show" @if($setting_data->top_bar_email_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->top_bar_email_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>رقم الهاتف*</label>
                                            <input type="text" name="top_bar_tel" class="form-control" value="{{ $setting_data->top_bar_tel }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>رابط صفحة الفيسبوك*</label>
                                            <input required type="text" name="top_bar_facebook" class="form-control" value="{{ $setting_data->top_bar_facebook }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>رابط صفحة انستاغرام</label>
                                            <input  type="text" name="top_bar_instagram" class="form-control" value="{{ $setting_data->top_bar_instagram }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>رابط صفحة يوتيوب</label>
                                            <input  type="text" name="top_bar_youtube" class="form-control" value="{{ $setting_data->top_bar_youtube }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>رابط صفحة لينكد إن (LinkedIn)</label>
                                            <input  type="text" name="top_bar_linkedin" class="form-control" value="{{ $setting_data->top_bar_linkedin ?? '' }}">
                                        </div>

                                        <div class="form-group mb-3">
                                            <label>حالة عرض السويال ميديا</label>
                                            <select name="top_bar_social_media_status" class="form-control">
                                                <option value="Show" @if($setting_data->top_bar_social_media_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->top_bar_social_media_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div>
                                        <!-- Top Bar End -->
                                    </div>

                                   



                                    <div class="pt_0 tab-pane fade" id="v-4" role="tabpanel" aria-labelledby="v-4-tab">
                                        <!-- color Start -->
                                        <p class="text-muted mb-4">هذان اللونان يلوّنان الموقع العام ولوحة الإدارة بالكامل. تُشتق منهما تلقائيًا كل الدرجات الغامقة والفاتحة، ويُعدَّل اللون قليلًا عند الحاجة حتى تبقى النصوص مقروءة. يظهر التغيير فور الحفظ.</p>
                                        <div class="form-group mb-3">
                                            <label for="theme_color_1">اللون الأساسي</label>
                                            <input type="text" id="theme_color_1" name="theme_color_1" class="form-control jscolor" value="{{ $setting_data->theme_color_1 }}" aria-describedby="theme_color_1_help">
                                            <small id="theme_color_1_help" class="form-text text-muted">الهيدر والفوتر والأزرار والعناوين وروابط الصفحات. يُفضّل لون غامق. لون الهوية: 1C3247</small>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label for="theme_color_2">لون التمييز</label>
                                            <input type="text" id="theme_color_2" name="theme_color_2" class="form-control jscolor" value="{{ $setting_data->theme_color_2 }}" aria-describedby="theme_color_2_help">
                                            <small id="theme_color_2_help" class="form-text text-muted">الخطوط المميزة والأيقونات وشريط الأرقام وعلامة الصفحة الحالية. لون الهوية: 9F7029</small>
                                        </div>
                                        <!-- color End -->
                                    </div>


                                    <div class="pt_0 tab-pane fade" id="v-5" role="tabpanel" aria-labelledby="v-5-tab">
                                        <!-- Analytic Start -->
                                        <div class="form-group mb-3">
                                            <label>Analytic ID</label>
                                            <input type="text" name="analytic_id" class="form-control" value="{{ $setting_data->analytic_id }}">
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>حالة تفعيل Google Analytics</label>
                                            <select name="analytic_status" class="form-control">
                                                <option value="Show" @if($setting_data->analytic_status == 'Show') selected @endif>مفعل</option>
                                                <option value="Hide" @if($setting_data->analytic_status == 'Hide') selected @endif>غير مفعل</option>
                                            </select>
                                        </div>
                                        <!-- Analytic End -->
                                    </div>

                                    <div class="pt_0 tab-pane fade " id="v-6" role="tabpanel" aria-labelledby="v-6-tab">
                                        <!-- Ranking Page Start -->
@php
    $meucRankingTitles = json_decode((string) ($setting_data->home_ranking_titles ?? ''), true) ?? [];
@endphp
                                        <!--<div class="form-group mb-3">-->
                                        <!--    <label>عدد الطلبة </label>-->
                                        <!--    <input type="text" name="ranking_student_no" class="form-control" value="{{ $setting_data->ranking_student_no }}">-->
                                        <!--</div>-->
                                        <!--<div class="form-group mb-3">-->
                                        <!--    <label>عدد التدريسيين </label>-->
                                        <!--    <input type="text" name="ranking_teachers_no" class="form-control" value="{{ $setting_data->ranking_teachers_no }}">-->
                                        <!--</div>-->
                                        

                                        <!--<div class="form-group mb-3">-->
                                        <!--    <label>عدد الاقسام </label>-->
                                        <!--    <input type="text" name="ranking_sections_no" class="form-control" value="{{ $setting_data->ranking_sections_no }}">-->
                                        <!--</div>-->
                                        <div class="form-group mb-3">
                                            <label>عدد المختبرات </label>
                                            <input type="text" name="ranking_labs_no" class="form-control" value="{{ $setting_data->ranking_labs_no }}">
                                        </div>

                                        <div class="form-group mb-3">
                                            <label>نص لماذا تختار كلية الشرق الاوسط</label>
                                            <textarea name="ranking_overview_text" class="form-control snote" cols="30" rows="10">{{ $setting_data->ranking_overview_text }}</textarea>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label> نص لماذا تختار كلية الشرق الاوسط باللغة الانكليزية</label>
                                            <textarea name="ranking_overview_text_en" class="form-control snote" cols="30" rows="10">{{ $setting_data->ranking_overview_text_en }}</textarea>
                                        </div>
                                        <h5 class="mt-4">عناوين وأوصاف قسم الأرقام</h5>
                                        <p>اترك حقل العنوان فارغًا لاستخدام العنوان الافتراضي بهذه اللغة.</p>
                                        @include('admin.ranking-heading-inputs', ['headingKey' => 'section', 'headingLabel' => 'عنوان قسم الأرقام', 'arabicPlaceholder' => 'ارقام عن كلية الشرق الاوسط الجامعة'])
                                        @include('admin.ranking-heading-inputs', ['headingKey' => 'global', 'headingLabel' => 'عنوان التصنيفات العالمية', 'arabicPlaceholder' => 'التصانيف العالمية'])
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات العالمية</label>
                                            <textarea name="ranking_global" class="form-control snote" cols="30" rows="10">{{ old('ranking_global', $setting_data->ranking_global) }}</textarea>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات العالمية باللغة الانكليزية</label>
                                            <textarea name="ranking_global_en" class="form-control snote" cols="30" rows="10">{{ old('ranking_global_en', $setting_data->ranking_global_en) }}</textarea>
                                        </div>

                                        @include('admin.ranking-heading-inputs', ['headingKey' => 'arabian', 'headingLabel' => 'عنوان التصنيفات العربية', 'arabicPlaceholder' => 'التصانيف على مستوى المنطقة العربية'])
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات العربية</label>
                                            <textarea name="ranking_arabian" class="form-control snote" cols="30" rows="10">{{ old('ranking_arabian', $setting_data->ranking_arabian) }}</textarea>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات العربية باللغة الانكليزية</label>
                                            <textarea name="ranking_arabian_en" class="form-control snote" cols="30" rows="10">{{ old('ranking_arabian_en', $setting_data->ranking_arabian_en) }}</textarea>
                                        </div>

                                        @include('admin.ranking-heading-inputs', ['headingKey' => 'local', 'headingLabel' => 'عنوان التصنيفات المحلية', 'arabicPlaceholder' => 'التصانيف المحلية'])
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات المحلية</label>
                                            <textarea name="ranking_local" class="form-control snote" cols="30" rows="10">{{ old('ranking_local', $setting_data->ranking_local) }}</textarea>
                                        </div>
                                        <div class="form-group mb-3">
                                            <label>وصف التصنيفات المحلية باللغة الانكليزية</label>
                                            <textarea name="ranking_local_en" class="form-control snote" cols="30" rows="10">{{ old('ranking_local_en', $setting_data->ranking_local_en) }}</textarea>
                                        </div>

                                        {{-- <div class="form-group mb-3">
                                            <label>حالة ظهور شريط الاخبار</label>
                                            <select name="news_ticker_status" class="form-control">
                                                <option value="Show" @if($setting_data->news_ticker_status == 'Show') selected @endif>عرض</option>
                                                <option value="Hide" @if($setting_data->news_ticker_status == 'Hide') selected @endif>اخفاء</option>
                                            </select>
                                        </div> --}}
                                        
                                        <!-- Ranking Page End -->
                                    </div>



                                    <div class="pt_0 tab-pane fade" id="v-disqus" role="tabpanel" aria-labelledby="v-disqus-tab">
                                        <!-- Disqus Start -->
                                        <div class="form-group mb-3">
                                            <label>Disqus Code</label>
                                            <textarea name="disqus_code" class="form-control" cols="30" rows="10" style="height:200px;">{{ $setting_data->disqus_code }}</textarea>
                                        </div>
                                        <!-- Disqus End -->
                                    </div>



                                    

                                    



                                </div>
                            </div>
                        </div>

                        <div class="form-group mt_30">
                            <button type="submit" class="btn btn-primary btn-block">تحديث</button>
                        </div>
                    </form>



                </div>
            </div>
        </div>
    </div>
</div>

<script>
   
</script>
@endsection
