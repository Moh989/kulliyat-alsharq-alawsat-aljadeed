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
use App\Models\HomeAdvertisement;
use App\Models\Setting;
use App\Models\Post;
use App\Models\SubCategory;
use App\Models\Video;
use App\Models\Category;
use App\Models\Language;
use App\Helper\Helpers;
use App\Models\Depart;
use App\Models\dynamicPages;
use App\Models\UploadCenter;

class DepartController extends Controller
{
    public function index($id)
    {
        Helpers::read_json();

        if(!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default','Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }    
        $current_language_id = Language::where('short_name',$current_short_name)->first()->id;
        
        $video_data = Video::where('language_id',$current_language_id)->orderBy('id','desc')->get();
        $depart_data = Depart::with('childrenRecursive')->findOrFail($id);
        $setting_data = Setting::where('id',1)->first();
        $departmentSlider=\App\Support\DepartmentSlider::load($depart_data);
        $departmentSliderNews=$departmentSlider['settings']['include_news']
            ? Post::where('depart_id',$depart_data->id)->where('is_slider',1)->latest('id')->limit(10)->get() : collect();
        $departmentSlides=\App\Support\HomeSlider::slides($departmentSlider,$departmentSliderNews,$current_short_name,10);
        // Limit posts per department instead of loading all
        $post_data = Post::with('rSubCategory')->orderBy('id','desc')->where('depart_id',$id)->limit(30)->get();
        $links_data = \App\Support\DynamicPageLinks::forLocation((int)$id,$current_short_name);
        $upload_center_data = UploadCenter::where('language_id',$current_language_id)->where("depart_id",$id)->where("show_on_home","1")->get();

        // $sub_category_data = SubCategory::with('rPost')->orderBy('sub_category_order','asc')->where('show_on_home','Show')->where('language_id',$current_language_id)->get();
        // $category_data = Category::orderBy('category_order','asc')->where('language_id',$current_language_id)->get();
        // $events_data = Post::with('rSubCategory')->orderBy('id','desc')->where('language_id',$current_language_id)->where('is_event','=','1')->where('event_time', '>=', date('Y-m-d'))->take(3)->get();
        
        return view('front.depart', compact('setting_data', 'post_data','video_data','depart_data','links_data', 'upload_center_data','departmentSlider','departmentSlides'));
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
        return app(HomeController::class)->search($request);
    }
}
