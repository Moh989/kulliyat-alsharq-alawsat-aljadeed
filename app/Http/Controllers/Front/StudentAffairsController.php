<?php
namespace App\Http\Controllers\Front;

use App\Helper\Helpers;
use App\Http\Controllers\Controller;
use App\Support\StudentNavigation;

class StudentAffairsController extends Controller
{
    public function index()
    {
        Helpers::read_json();
        $english=(session('session_short_name') ?: \App\Models\Language::where('is_default','Yes')->value('short_name'))==='en';
        return view('front.student-affairs',['studentGroups'=>StudentNavigation::groups($english)]);
    }
}
