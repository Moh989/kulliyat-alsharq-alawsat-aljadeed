<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Author;
use App\Support\ProfilePhoto;
use Hash;
use Auth;

class AuthorProfileController extends Controller
{
    public function index()
    {
        return view('author.profile');
    }

    public function profile_submit(Request $request)
    {
        $author_data = Author::where('email',Auth::guard('author')->user()->email)->first();
        $oldPhoto = $author_data->photo;

        $request->validate([
            'name' => 'required',
            'email' => 'required|email'
        ]);

        if($request->password!='') {
            $request->validate([
                'password' => 'required',
                'retype_password' => 'required|same:password'
            ]);
            $author_data->password = Hash::make($request->password);
        }

        if($request->hasFile('photo')) {
            $request->validate([
                'photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            $author_data->photo = ProfilePhoto::store($request->file('photo'));
        }

        
        $author_data->name = $request->name;
        $author_data->email = $request->email;
        $author_data->update();

        if ($request->hasFile('photo')) {
            ProfilePhoto::delete($oldPhoto);
        }

        return redirect()->back()->with('success', 'Profile information is saved successfully.');
    }
}
