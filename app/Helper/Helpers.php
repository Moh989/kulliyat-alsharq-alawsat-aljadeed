<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */
namespace App\Helper;

use Illuminate\Http\Request;
use App\Models\Language;
use File;

class Helpers
{
    public static function read_json()
    {        
        if(!session()->get('session_short_name')) {
            $default_lang_data = Language::where('is_default','Yes')->first();
            $current_short_name = $default_lang_data->short_name;
        }
        else 
        {
            $current_short_name = session()->get('session_short_name');
        }

        $json_data = json_decode(file_get_contents(resource_path('languages/'.$current_short_name.'.json')));
        foreach($json_data as $key=>$value) {
            define($key,$value);
        }
    }
}