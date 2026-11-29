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
use Illuminate\validation\Rule;
use App\Mail\Websitemail;
use App\Models\Author;
use App\Support\ProfilePhoto;
use Hash;
use Auth;

class AdminAuthorController extends Controller
{
    public function show()
    {
        $authors = Author::get();
        return view('admin.author_show', compact('authors'));
    }

    public function create()
    {
        return view('admin.author_create');
    }

    public function store(Request $request)
    {
        $author = new Author();

        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:authors',
            'password' => 'required',
            'retype_password' => 'required|same:password'
        ]);

        if($request->hasFile('photo')) {
            $request->validate([
                'photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            $author->photo = ProfilePhoto::store($request->file('photo'));
        }
        
        $author->name = $request->name;
        $author->email = $request->email;
        $author->password = Hash::make($request->password);
        $author->token = '';
        $author->save();

        // Send email
        $subject = 'Your account is created to the website';
        $message = 'Hi, your account is created successfully and now you can login to our system from the front end login page. Please go to this link: <br><br>';
        $message .= '<a href="'.route('login').'">';
        $message .= 'Click on this link';
        $message .= '</a>';
        $message .= '<br><br>Please see your password here and after login, change that immediately:<br>';
        $message .= $request->password;

        \Mail::to($request->email)->send(new Websitemail($subject,$message));

        return redirect()->route('admin_author_show')->with('success', 'Author account is created successfully.');
    }

    public function edit($id)
    {
        $author_data = Author::where('id',$id)->first();
        return view('admin.author_edit', compact('author_data'));
    }

    public function update(Request $request,$id) 
    {
        $author = Author::where('id',$id)->first();
        $oldPhoto = $author->photo;

        $request->validate([
            'name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('authors')->ignore($author->id)
            ]
        ]);

        if($request->password!='') {
            $request->validate([
                'password' => 'required',
                'retype_password' => 'required|same:password'
            ]);
            $author->password = Hash::make($request->password);
        }

        if($request->hasFile('photo')) {
            $request->validate([
                'photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            $author->photo = ProfilePhoto::store($request->file('photo'));
        }
        
        $author->name = $request->name;
        $author->email = $request->email;
        $author->update();

        if ($request->hasFile('photo')) {
            ProfilePhoto::delete($oldPhoto);
        }

        return redirect()->route('admin_author_show')->with('success', 'Data is updated successfully.');
    }

    public function delete($id)
    {
        $author = Author::where('id',$id)->first();
        $photo = $author->photo;
        $author->delete();
        ProfilePhoto::delete($photo);

        return redirect()->route('admin_author_show')->with('success', 'Author is deleted successfully.');

    }
}
