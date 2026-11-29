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
use App\Models\SubCategory;
use App\Models\Post;
use App\Helper\Helpers;
use App\Models\Language;

class SubCategoryController extends Controller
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

        $sub_category_data = SubCategory::where('id',$id)->first();
        
        if (!$sub_category_data) {
            abort(404);
        }
        
        $post_data = Post::with('rSubCategory')->where('sub_category_id',$id)->orderBy('id','desc')
            ->where(function ($query) use ($current_language_id, $current_short_name) {
                $query->where('language_id', $current_language_id);
                // Existing news records also carry an English translation in the same row.
                if ($current_short_name === 'en') {
                    $query->orWhere(function ($translated) {
                        $translated->whereNotNull('post_title_en')->where('post_title_en', '!=', '');
                    });
                }
            })->paginate(6);
        return view('front.sub_category', compact('sub_category_data','post_data'));


        
    }
}
