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
use App\Models\Infograph;

class AdminInfographController extends Controller
{
    public function show()
    {
        $infographs = Infograph::get();
        return view('admin.infograph_show', compact('infographs'));
    }

    public function create()
    {
        return view('admin.infograph_create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'caption' => 'required',
            'infograph' => 'required|image|mimes:jpg,jpeg,png,gif'
        ]);

        $now = time();
        $ext = $request->file('infograph')->extension();
        $final_name = 'infograph_'.$now.'.'.$ext;
        $request->file('infograph')->move(public_path('uploads/'),$final_name);

        $infograph = new Infograph();
        $infograph->infograph = $final_name;
        $infograph->caption = $request->caption;
        $infograph->language_id = $request->language_id;
        $infograph->save();

        return redirect()->route('admin_infograph_show')->with('success', 'Data is added successfully.');
    }

    public function edit($id)
    {
        $infograph_data = Infograph::where('id',$id)->first();
        return view('admin.infograph_edit', compact('infograph_data'));
    }

    public function update(Request $request,$id) 
    {
        $infograph_data = Infograph::where('id',$id)->first();

        if($request->hasFile('infograph')) {
            $request->validate([
                'infograph' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            unlink(public_path('uploads/'.$infograph_data->infograph));

            $now = time();
            $ext = $request->file('infograph')->extension();
            $final_name = 'infograph_'.$now.'.'.$ext;
            $request->file('infograph')->move(public_path('uploads/'),$final_name);

            $infograph_data->infograph = $final_name;
        }

        $infograph_data->caption = $request->caption;
        $infograph_data->language_id = $request->language_id;
        $infograph_data->update();

        return redirect()->route('admin_infograph_show')->with('success', 'Data is updated successfully.');
    }

    public function delete($id)
    {
        $infograph_data = Infograph::where('id',$id)->first();
        unlink(public_path('uploads/'.$infograph_data->infograph));
        $infograph_data->delete();

        return redirect()->route('admin_infograph_show')->with('success', 'Data is deleted successfully.');

    }

}
