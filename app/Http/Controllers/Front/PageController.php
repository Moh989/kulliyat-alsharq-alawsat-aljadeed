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
use App\Models\Post;
use App\Models\Tag;
use App\Models\Admin;
use App\Models\Author;
use App\Helper\Helpers;
use App\Models\dynamicPages;

class PageController extends Controller
{
    public function detail($id)
    {
        $page_detail = dynamicPages::with('rDepart')->find($id);
        if(!$page_detail && \Illuminate\Support\Facades\Schema::hasTable('content_origins')){
            $origin=\App\Models\ContentOrigin::where('source_key','legacy-page:'.(int)$id)->where('local_table','dynamic_pages')->first();
            if($origin&&dynamicPages::whereKey($origin->local_id)->exists())return redirect()->route('page_detail',['id'=>$origin->local_id,'lang'=>$origin->metadata['locale']??'ar'],301);
        }
        abort_unless($page_detail,404);
        Helpers::read_json();
        // Update page view count
        $new_value = $page_detail->visitors+1;
        $page_detail->visitors = $new_value;
        $page_detail->update();

        return view('front.page_detail', compact('page_detail'));
    }
}
