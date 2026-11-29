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
use App\Models\Language;
use App\Helper\Helpers;

class ContactController extends Controller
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
        return view('front.contact', compact('page_data'));
    }

    public function send_email(Request $request)
    {
        // Request-local translations also work when a catalog entry is missing.
        // Do not define global constants on a POST that only returns JSON/a redirect.
        $language = $request->session()->get('session_short_name')
            ?: Language::where('is_default', 'Yes')->value('short_name');
        $isEnglish = $language === 'en';
        $texts = json_decode(file_get_contents(resource_path('languages/'.($isEnglish ? 'en' : 'ar').'.json')), true) ?? [];
        $success = $texts['SUCCESS_CONTACT'] ?? ($isEnglish
            ? 'Your message has been received. We will contact you soon.'
            : 'تم استلام رسالتك بنجاح، وسنتواصل معك قريباً.');

        $validator = \Validator::make($request->all(),[
            'name'=>'required|string|max:160',
            'email' => 'required|email|max:200',
            'message' => 'required|string|max:8000',
            'privacy_consent' => 'required|accepted',
            'website' => 'nullable|string|max:0'
        ],[
            'name.required' => $texts['ERROR_NAME_REQUIRED'],
            'email.required' => $texts['ERROR_EMAIL_REQUIRED'],
            'email.email' => $texts['ERROR_EMAIL_VALID'],
            'message.required' => $texts['ERROR_MESSAGE_REQUIRED'],
            'privacy_consent.required' => $isEnglish ? 'Please consent to the use of your details for follow-up.' : 'يرجى الموافقة على استخدام بياناتك لمتابعة الرسالة.',
            'privacy_consent.accepted' => $isEnglish ? 'Please consent to the use of your details for follow-up.' : 'يرجى الموافقة على استخدام بياناتك لمتابعة الرسالة.',
        ]);
        if ($validator->fails()) {
            return $request->expectsJson()
                ? response()->json(['code'=>0, 'error_message'=>$validator->errors()->toArray()], 422)
                : redirect()->route('contact')->withErrors($validator)->withInput($request->except('_token', 'website'));
        }

        $message = app(\App\Services\InstitutionalMessageService::class)->receive($validator->validated(), 'contact');
        $confirmation = $success.' — '.$message->reference;
        return $request->expectsJson()
            ? response()->json(['code'=>1, 'success_message'=>$confirmation, 'reference'=>$message->reference])
            : redirect()->route('contact')->with('contact_success', $confirmation);
    }
}
