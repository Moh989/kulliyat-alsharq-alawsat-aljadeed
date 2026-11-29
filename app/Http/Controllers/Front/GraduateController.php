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
use App\Models\Graduate;
use App\Models\Language;
use App\Helper\Helpers;

class GraduateController extends Controller
{
    // public function index()
    // {
    //     Helpers::read_json();
    //      if(!session()->get('session_short_name')) {
    //         $current_short_name = Language::where('is_default','Yes')->first()->short_name;
    //     } else {
    //         $current_short_name = session()->get('session_short_name');
    //     }    
    //     $current_language_id = Language::where('short_name',$current_short_name)->first()->id;
        
    //     $page_data = Page::where('language_id',$current_language_id)->first();
    //     $graduates = Graduate::all();
    //     return view('front.graduates', compact('graduates', 'page_data'));
    // }
    
    public function index(Request $request)
    {
        Helpers::read_json();
        $request->validate(array_fill_keys(['grad_name','grad_depart','study_type','trial','aveg','accept_year'], ['nullable','string','max:160']));

        if(!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default', 'Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }

        $current_language_id = Language::where('short_name', $current_short_name)->first()->id;
        $page_data = Page::where('language_id', $current_language_id)->first();

        // Build query with only needed columns to reduce memory usage
        $query = Graduate::select('grad_id', 'grad_name', 'grad_depart', 'study_type', 'trial', 'aveg', 'accept_year');

        if ($request->filled('grad_name')) {
            $query->where('grad_name', 'like', '%' . $request->grad_name . '%');
        }
        if ($request->filled('grad_depart')) {
            $query->where('grad_depart', $request->grad_depart);
        }
        if ($request->filled('study_type')) {
            $query->where('study_type', $request->study_type);
        }
        if ($request->filled('trial')) {
            $query->where('trial', $request->trial);
        }
        if ($request->filled('aveg')) {
            $query->where('aveg', $request->aveg);
        }
        if ($request->filled('accept_year')) {
            $query->where('accept_year', $request->accept_year);
        }

        $graduates = $query->paginate(30);
        $graduates->appends($request->all());

        // Cache filter options for 60 minutes to avoid 4 separate DISTINCT queries on every request
        $departments = cache()->remember('grad_filter_departments', 3600, function () {
            return Graduate::select('grad_depart')->distinct()->whereNotNull('grad_depart')->where('grad_depart', '!=', '')->orderBy('grad_depart')->pluck('grad_depart');
        });
        $years = cache()->remember('grad_filter_years', 3600, function () {
            return Graduate::select('accept_year')->distinct()->whereNotNull('accept_year')->where('accept_year', '!=', '')->orderBy('accept_year', 'desc')->pluck('accept_year');
        });
        $study_types = cache()->remember('grad_filter_study_types', 3600, function () {
            return Graduate::select('study_type')->distinct()->whereNotNull('study_type')->where('study_type', '!=', '')->orderBy('study_type')->pluck('study_type');
        });
        $trials = cache()->remember('grad_filter_trials', 3600, function () {
            return Graduate::select('trial')->distinct()->whereNotNull('trial')->where('trial', '!=', '')->orderBy('trial')->pluck('trial');
        });

        return view('front.graduates', compact('graduates', 'page_data', 'departments', 'years', 'study_types', 'trials'));
    }
}

