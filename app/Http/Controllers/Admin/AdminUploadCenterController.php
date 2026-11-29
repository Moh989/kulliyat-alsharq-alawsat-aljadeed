<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UploadCenter;
use App\Models\Language;
use Auth;
use DB;

class AdminUploadCenterController extends Controller
{
    public function show()
    {
        $depart_id = auth()->user()->depart_id;
        $admin_type = auth()->user()->user_type;

        if($admin_type == 'admin') {
            $files = UploadCenter::with('rLanguage','rAdmin')->where('depart_id', '=', '0')->orderBy("id", "desc")->get();
        }

        if($admin_type == 'depart') {
            $files = UploadCenter::with('rLanguage')->where('depart_id', '=', $depart_id)->get();
        }

        if($admin_type == 'media') {
            $files = UploadCenter::with('rLanguage')->where('depart_id', '=', '0')->get();
        }

        return view('admin.uploadCenter_show', compact('files'));
    }

    public function create()
    {
        $global_language_data = Language::all();
        return view('admin.uploadCenter_create', compact('global_language_data'));
    }

    public function store(Request $request)
    {
        $depart_id = Auth::guard('admin')->user()->depart_id;
        $admin_type = Auth::guard('admin')->user()->user_type;

        $request->validate([
            'file_title' => 'required',
            'file_description' => 'required',
            'file_upload' => 'required|file|mimes:jpg,jpeg,png,gif,pdf,doc,docx,zip'
        ]);

        $now = time();
        $ext = $request->file('file_upload')->extension();
        $final_name = 'file_upload_'.$now.'.'.$ext;
        $request->file('file_upload')->move(public_path('uploads/'), $final_name);

        $file = new UploadCenter();
        $file->file_title = $request->file_title;
        $file->file_description = $request->file_description;
        $file->file_upload = $final_name;
        $file->is_share = $request->is_share;
        $file->depart_id = $admin_type == 'admin' || $admin_type == 'media' ? '0' : $depart_id;
        $file->show_on_home = $request->show_on_home;
        $file->language_id = $request->language_id;
        $file->save();

        return redirect()->route('admin_uploadCenter_show')->with('success', 'Data is added successfully.');
    }

    public function edit($id)
    {
        $file = UploadCenter::where('id', $id)->first();
        $global_language_data = Language::all();
        return view('admin.uploadCenter_edit', compact('file', 'global_language_data'));
    }

    public function update(Request $request, $id)
    {
        $depart_id = Auth::guard('admin')->user()->depart_id;
        $admin_type = Auth::guard('admin')->user()->user_type;

        $request->validate([
            'file_title' => 'required',
            'file_description' => 'required'
        ]);

        $file = UploadCenter::where('id', $id)->first();

        if($request->hasFile('file_upload')) {
            $request->validate([
                'file_upload' => 'file|mimes:jpg,jpeg,png,gif,pdf,doc,docx,zip'
            ]);
            if(file_exists(public_path('uploads/'.$file->file_upload))) {
                unlink(public_path('uploads/'.$file->file_upload));
            }

            $now = time();
            $ext = $request->file('file_upload')->extension();
            $final_name = 'file_upload_'.$now.'.'.$ext;
            $request->file('file_upload')->move(public_path('uploads/'), $final_name);
            $file->file_upload = $final_name;
        }

        $file->file_title = $request->file_title;
        $file->file_description = $request->file_description;
        $file->is_share = $request->is_share;
        $file->depart_id = $admin_type == 'admin' ? '0' : $depart_id;
        $file->language_id = $request->language_id;
        $file->show_on_home = $request->show_on_home;
        $file->update();

        return redirect()->route('admin_uploadCenter_show')->with('success', 'Data is updated successfully.');
    }

    public function delete($id)
    {
        $file = UploadCenter::where('id', $id)->first();
        if(file_exists(public_path('uploads/'.$file->file_upload))) {
            unlink(public_path('uploads/'.$file->file_upload));
        }

        $file->delete();

        return redirect()->route('admin_uploadCenter_show')->with('success', 'Data is deleted successfully.');
    }
}
