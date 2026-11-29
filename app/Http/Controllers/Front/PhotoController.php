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
use App\Models\Photo;
use App\Models\Language;
use App\Helper\Helpers;

class PhotoController extends Controller
{
    /**
     * Load language file and return current language ID
     */
    private function loadLanguage()
    {
        // Get current language
        if(!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default','Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }    
        $current_language_id = Language::where('short_name',$current_short_name)->first()->id;

        // Load language file
        $json_data = json_decode(file_get_contents(resource_path('languages/'.$current_short_name.'.json')));
        foreach($json_data as $key=>$value) {
            if(!defined($key)) {
                define($key, $value);
            }
        }

        return $current_language_id;
    }

    public function index()
    {
        $current_language_id = $this->loadLanguage();
        
        $photos = Photo::forLanguage($current_language_id)
            ->orderBy('id', 'desc')
            ->paginate(8);
            
        return view('front.photo_gallery', compact('photos'));
    }
}
