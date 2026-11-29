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
use App\Models\Video;
use App\Models\Language;
use App\Helper\Helpers;

class VideoController extends Controller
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
        
        $videoQuery=Video::forLanguage($current_language_id);
        if(is_scalar($request->query('video'))&&ctype_digit((string)$request->query('video')))$videoQuery->whereKey((int)$request->query('video'));
        $videos=$videoQuery->orderByDesc('created_at')->orderByDesc('id')->paginate(8)->withQueryString();
        return view('front.video_gallery', compact('videos'));
    }
}
