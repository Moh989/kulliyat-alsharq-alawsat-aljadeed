<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\Post;
use App\Models\SubCategory;
use App\Models\Video;
use App\Models\Language;
use App\Helper\Helpers;
use App\Models\dynamicPages;
use App\Models\UploadCenter; 
use App\Models\TopStudent;
use App\Support\TopStudentDirectory;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\ConnectionException;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        Helpers::read_json();

        if(!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default','Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }    
        $current_language_id = Language::where('short_name',$current_short_name)->first()->id;
        
        $video_data = Video::forLanguage($current_language_id)->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get();
        $setting_data = Setting::where('id',1)->first();
        $slider_post_data = Post::with('rSubCategory')->orderBy('id','desc')->where('depart_id','=','0')->where('is_slider','=','1')->limit(10)->get();

        $sub_category_data = SubCategory::where('show_on_home', 'Show')->orderBy('sub_category_order')->get();
        $news_categories = $sub_category_data->reject(fn ($category) => $category->home_section === 'announcements');
        $announcement_categories = $sub_category_data->filter(fn ($category) => $category->home_section === 'announcements');
        $latest_news_data = Post::with('rSubCategory')->whereIn('sub_category_id', $news_categories->pluck('id'))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get();
        $announcements_data = Post::with('rSubCategory')->whereIn('sub_category_id', $announcement_categories->pluck('id'))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get();
        $links_data = \App\Support\DynamicPageLinks::forLocation(0,$current_short_name);
        $upload_center_data = UploadCenter::whereIn('language_id', [$current_language_id, Language::where('is_default','Yes')->value('id')])->where("depart_id","0")->where("show_on_home","1")->get(); 
        // Cache API response for 30 minutes to avoid external HTTP call on every page load
        $isLocalPreview = app()->environment('local') && config('meuc.local_preview') && config('database.default') === 'sqlite';
        $api_analysis_data = $isLocalPreview ? ['students_count' => 1339, 'instructors_count' => 83, 'departments_count' => 8, 'labs_count' => 12] : cache()->remember('api_analysis_data', 1800, function () {
            if (!config('meuc.erp_token')) return ['error' => 'No data available.'];
            try {
                $api_analysis_response = Http::withHeaders([
                    'Authorization' => 'token '.config('meuc.erp_token')
                ])->timeout(5)
                ->get('https://erp.meuc.edu.iq/api/method/landing_analysis');

                if ($api_analysis_response->successful() && !empty($api_analysis_response->json('data'))) {
                    return $api_analysis_response->json('data');
                }
            } catch (RequestException | ConnectionException $e) {
                // Connection error - return fallback
            }

            return [
                'students_count' => 'N/A',
                'instructors_count' => 'N/A',
                'departments_count' => 'N/A',
                'error' => 'No data available.'
            ];
        });
        
        $top_students_data = TopStudent::with('rDepart')->get();
        $studentFilters = $request->query();
        if (\App\Support\OfficialContent::ready() && !array_key_exists('student_year', $studentFilters)) $studentFilters['student_year'] = 'all';
        $studentDirectory = TopStudentDirectory::make($top_students_data, $current_short_name === 'en', $studentFilters);

        return view('front.home', compact(
            'setting_data', 'slider_post_data', 'video_data', 'links_data', 'upload_center_data',
            'api_analysis_data', 'studentDirectory', 'latest_news_data', 'announcements_data',
            'news_categories', 'announcement_categories'
        ));
    }

    public function get_subcategory_by_category($id)
    {
        Helpers::read_json();
        
        $sub_category_data = SubCategory::where('category_id',$id)->get();
        $response = "<option value=''>".SELECT_SUBCATEGORY."</option>";
        foreach($sub_category_data as $item) {
            $response .= '<option value="'.$item->id.'">'.$item->sub_category_name.'</option>';
        }

        return response()->json(['sub_category_data'=>$response]);
    }

    public function search(Request $request)
    {
        Helpers::read_json();
        if($request->isMethod('post'))return redirect()->route('search_result',array_filter(['text_item'=>\App\Support\SiteSearch::query($request),'type'=>is_string($request->input('type'))?$request->input('type'):null,'sub_category'=>is_scalar($request->input('sub_category'))?$request->input('sub_category'):null],fn($value)=>$value!==null));
        return view('front.search_result',\App\Support\SiteSearch::search($request,session('session_short_name','ar')==='en'));
    }
}
