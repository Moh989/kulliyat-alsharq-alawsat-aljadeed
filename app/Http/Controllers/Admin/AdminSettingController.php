<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;

class AdminSettingController extends Controller
{
    public function index()
    {
        $setting_data = Setting::where('id',1)->first();
        return view('admin.setting', compact('setting_data'));
    }

    public function updateCampusPhoto(Request $request)
    {
        abort_unless(auth('admin')->user()->user_type === 'admin', 403);

        $request->validate([
            'action' => ['required', \Illuminate\Validation\Rule::in(['upload', 'reset'])],
            'campus_photo' => ['required_if:action,upload', 'nullable', 'file', 'image',
                'mimetypes:image/jpeg,image/png,image/webp', 'max:5120',
                'dimensions:max_width=6000,max_height=6000'],
        ], [
            'campus_photo.required_if' => 'يرجى اختيار صورة الحرم الجامعي.',
            'campus_photo.image' => 'الملف المختار ليس صورة صالحة.',
            'campus_photo.mimetypes' => 'استخدم صورة بصيغة JPG أو PNG أو WebP.',
            'campus_photo.max' => 'الحد الأقصى لحجم الصورة هو 5 ميغابايت.',
            'campus_photo.dimensions' => 'أقصى أبعاد مسموحة للصورة هي 6000 × 6000 بكسل.',
        ]);

        \App\Support\CampusPhoto::save(
            $request->input('action') === 'reset' ? null : $request->file('campus_photo')
        );

        return redirect()->to(route('admin_setting').'#campus-photo-settings')->with(
            'campus_photo_saved',
            $request->input('action') === 'reset'
                ? 'تم استرجاع صورة الواجهة البيج المعتمدة.'
                : 'تم حفظ صورة الحرم الجامعي وتحديثها في الرئيسية وصفحات الأقسام.'
        );
    }

    public function updateHomeSlider(Request $request)
    {
        $request->validate([
            'home_slider_image' => 'required|file|image|mimetypes:image/jpeg,image/png|max:5120',
        ], [
            'home_slider_image.required' => 'يرجى اختيار صورة السلايدر.',
            'home_slider_image.image' => 'الملف المختار ليس صورة صالحة.',
            'home_slider_image.mimetypes' => 'يرجى اختيار صورة بصيغة JPG أو PNG.',
            'home_slider_image.max' => 'الحد الأقصى لحجم الصورة هو 5 ميغابايت.',
        ]);

        $image = $request->file('home_slider_image');
        $extension = $image->getMimeType() === 'image/png' ? 'png' : 'jpg';
        $name = 'meuc-home-'.bin2hex(random_bytes(16)).'.'.$extension;
        $directory = public_path('uploads');
        $pointer = storage_path('app/meuc-home-slider.txt');

        $previousPointer = is_file($pointer) ? \Illuminate\Support\Facades\File::get($pointer) : null;
        // Publish the selected filename only after the upload is complete.
        $image->move($directory, $name);
        try {
            \Illuminate\Support\Facades\File::replace($pointer, $name);
            \App\Support\HomeSlider::syncLegacyImage('uploads/'.$name);
        } catch (\Throwable $error) {
            if ($previousPointer === null) \Illuminate\Support\Facades\File::delete($pointer);
            else \Illuminate\Support\Facades\File::replace($pointer, $previousPointer);
            \Illuminate\Support\Facades\File::delete($directory.'/'.$name);
            throw $error;
        }

        return redirect()->route('admin_setting')->with('meuc_slider_saved', true);
    }

    public function updateHomeCounters(Request $request)
    {
        $input = $request->validate([
            'home_counters_enabled' => ['required', 'boolean'],
            'home_counters_visible' => ['sometimes', 'array'],
            'home_counters_visible.*' => ['string', 'distinct',
                \Illuminate\Validation\Rule::in(array_keys(\App\Support\HomeCounterVisibility::LABELS))],
        ]);

        \App\Support\HomeCounterVisibility::save(
            (bool) $input['home_counters_enabled'],
            $input['home_counters_visible'] ?? []
        );

        return redirect()->to(route('admin_setting').'#home-counter-settings')
            ->with('home_counters_saved', true);
    }

    public function updateHomeVideo(Request $request)
    {
        $input = $request->validate([
            'home_video_url' => ['required', 'string', 'max:2048'],
        ], [
            'home_video_url.required' => 'أدخل رابط فيديو يوتيوب.',
            'home_video_url.string' => 'أدخل رابط فيديو يوتيوب صالحاً.',
            'home_video_url.max' => 'الرابط أطول من الحد المسموح.',
        ]);

        $id = \App\Support\HomePageVideo::idFromUrl($input['home_video_url']);
        if ($id === null) {
            return redirect()->route('admin_setting')
                ->withErrors(['home_video_url' => 'أدخل رابط الفيديو من youtube.com أو youtu.be.'])
                ->withInput($request->only('home_video_url'));
        }

        \Illuminate\Support\Facades\File::replace(storage_path('app/meuc-home-video-id.txt'), $id."\n");
        return redirect()->route('admin_setting')->with('meuc_home_video_saved', true);
    }

    public function update(Request $request)
    {
        $request->validate([
            'news_ticker_total' => 'required',
            'meuc_ranking_titles' => ['sometimes', 'array:ar,en'],
            'meuc_ranking_titles.*' => ['array:section,global,arabian,local'],
            'meuc_ranking_titles.*.*' => ['nullable', 'string', 'max:200'],
        ]);

        $setting = Setting::where('id',1)->first();
        $setting->news_ticker_total = $request->news_ticker_total;
        $setting->news_ticker_status = $request->news_ticker_status;
        $setting->video_total = 5;
        $setting->video_status = $request->video_status;

        if($request->hasFile('logo')) {
            $request->validate([
                'logo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);


            $file_path = public_path('uploads/'.$setting->logo);

            if (file_exists($file_path)) {
                unlink($file_path);
            } else {
                error_log('File not found: ' . $file_path);
            }
            // unlink(public_path('uploads/'.$setting->logo));



            $ext = $request->file('logo')->extension();
            $final_name = 'logo'.'.'.$ext;
            $request->file('logo')->move(public_path('uploads/'),$final_name);
            $setting->logo = $final_name;
        }

        if($request->hasFile('favicon')) {
            $request->validate([
                'favicon' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            $file_path_favicon = public_path('uploads/'.$setting->favicon);

            if (file_exists($file_path_favicon)) {
                unlink($file_path_favicon);
            } else {
                error_log('File not found: ' . $file_path_favicon);
            }

           
            $ext = $request->file('favicon')->extension();
            $final_name = 'favicon'.'.'.$ext;
            $request->file('favicon')->move(public_path('uploads/'),$final_name);
            $setting->favicon = $final_name;
        }


        $setting->top_bar_status = $request->top_bar_status;
        $setting->top_bar_email = $request->top_bar_email;
        $setting->top_bar_tel = $request->top_bar_tel;
        $setting->top_bar_facebook = $request->top_bar_facebook;
        $setting->top_bar_instagram = $request->top_bar_instagram;
        $setting->top_bar_youtube = $request->top_bar_youtube;
        $setting->top_bar_linkedin = $request->top_bar_linkedin;
        $setting->top_bar_email_status = $request->top_bar_email_status;
        $setting->top_bar_social_media_status = $request->top_bar_social_media_status;
        $setting->theme_color_1 = $request->theme_color_1;
        $setting->theme_color_2 = $request->theme_color_2;
        $setting->analytic_id = $request->analytic_id;
        $setting->analytic_status = $request->analytic_status;
        $setting->disqus_code = $request->disqus_code;
        $setting->ranking_local = $request->ranking_local;
        $setting->ranking_local_en = $request->ranking_local_en;
        $setting->ranking_arabian = $request->ranking_arabian;
        $setting->ranking_arabian_en = $request->ranking_arabian_en;
        $setting->ranking_global = $request->ranking_global;
        $setting->ranking_global_en = $request->ranking_global_en;
        $setting->ranking_student_no = $request->ranking_student_no;
        $setting->ranking_teachers_no = $request->ranking_teachers_no;
        $setting->ranking_sections_no = $request->ranking_sections_no;
        $setting->ranking_labs_no = $request->ranking_labs_no;
        $setting->ranking_overview_text = $request->ranking_overview_text;
        $setting->ranking_overview_text_en = $request->ranking_overview_text_en;
        $setting->home_mission_en = $request->home_mission_en;
        $setting->home_mission = $request->home_mission;

        if ($request->has('meuc_ranking_titles')) {
            $titles = json_decode((string) $setting->home_ranking_titles, true) ?? [];
            foreach ($request->input('meuc_ranking_titles') as $language => $headings) {
                foreach ($headings as $key => $value) {
                    $text = trim((string) $value);
                    if ($text === '') {
                        unset($titles[$language][$key]);
                    } else {
                        $titles[$language][$key] = $text;
                    }
                }
            }
            $setting->home_ranking_titles = json_encode($titles, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        $setting->update();
        $layout=\App\Support\SiteContent::read('home');
        if($layout&&$request->has('meuc_ranking_titles')){
            foreach(['ar','en']as $lang)if($request->filled('meuc_ranking_titles.'.$lang.'.section'))$layout['numbers']['title_'.$lang]=$request->input('meuc_ranking_titles.'.$lang.'.section');
            \App\Support\SiteContent::write('home',$layout);
        }

        return redirect()->route('admin_setting')->with('success', 'Data is updated successfully.');
    }
}
