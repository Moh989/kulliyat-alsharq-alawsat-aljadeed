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
use App\Models\Page;
use App\Models\Faq;
use App\Models\Language;
use App\Helper\Helpers;

class FaqController extends Controller
{
    public function index()
    {
        Helpers::read_json();

        if(!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default','Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }    
        $current_language_id = Language::where('short_name',$current_short_name)->first()->id;
        
        $page_data = Page::where('language_id',$current_language_id)->first();
        $faq_data = Faq::where('language_id',$current_language_id)->get();
        $bound_resource=\App\Support\SiteContent::bound('admissions');
        $page_data->faq_detail=\App\Support\SiteContent::pageBody('admissions',$current_short_name==='en',$page_data->faq_detail);
        return view('front.faq', compact('page_data', 'faq_data','bound_resource'));
    }
}
