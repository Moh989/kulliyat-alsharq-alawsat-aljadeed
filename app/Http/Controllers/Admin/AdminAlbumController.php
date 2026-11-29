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
use App\Models\Album;
use App\Models\Language;
use App\Services\ImageService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminAlbumController extends Controller
{
    protected $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }

    public function index()
    {
        $albums = Album::with('rLanguage')->orderBy('id', 'desc')->get();
        return view('admin.album_show', compact('albums'));
    }
    
    public function show()
    {
        $albums = Album::with('rLanguage')->orderBy('id', 'desc')->get();
        return view('admin.album_show', compact('albums'));
    }

    public function create()
    {
        $languages = Language::orderBy('id', 'asc')->get();
        return view('admin.album_create', compact('languages'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'photo' => 'required|image|mimes:jpg,jpeg,png,gif',
            'name_en' => 'nullable|string|max:500',
            'description_en' => 'nullable|string|max:10000',
            'language_id' => 'required'
        ]);

        // Generate slug
        $slug = Str::slug($request->name);
        $slug_count = Album::where('slug', $slug)->count();
        if($slug_count > 0) {
            $slug = $slug . '-' . ($slug_count + 1);
        }

        // Handle photo upload with compression
        $photo_path = '';
        if($request->hasFile('photo')) {
            $profile = $this->imageService->getCompressionProfile('default');
            $photo_path = $this->imageService->compressAndSave(
                $request->file('photo'),
                'uploads/albums',
                $profile['quality'],
                $profile['max_width'],
                $profile['max_height']
            );
            $photo_path = basename($photo_path);
        }

        // Create album
        $album = new Album();
        $album->name = $request->name;
        $album->name_en = $request->name_en;
        $album->slug = $slug;
        $album->label = $request->label;
        $album->description = $request->description;
        $album->description_en = $request->description_en;
        $album->photo = $photo_path;
        $album->language_id = $request->language_id;
        $album->save();

        return redirect()->route('admin_album_show')->with('success', 'Album is added successfully.');
    }

    public function edit($id)
    {
        $album = Album::findOrFail($id);
        $languages = Language::orderBy('id', 'asc')->get();
        return view('admin.album_edit', compact('album', 'languages'));
    }

    public function update(Request $request, $id)
    {
        $album = Album::findOrFail($id);

        $request->validate([
            'name' => 'required',
            'name_en' => 'nullable|string|max:500',
            'description_en' => 'nullable|string|max:10000',
            'language_id' => 'required'
        ]);

        // Handle photo upload with compression
        if($request->hasFile('photo')) {
            $request->validate([
                'photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            // Delete old photo
            if(file_exists(public_path('uploads/albums/'.$album->photo)) && $album->photo != '') {
                unlink(public_path('uploads/albums/'.$album->photo));
            }

            $profile = $this->imageService->getCompressionProfile('default');
            $photo_path = $this->imageService->compressAndSave(
                $request->file('photo'),
                'uploads/albums',
                $profile['quality'],
                $profile['max_width'],
                $profile['max_height']
            );
            $album->photo = basename($photo_path);
        }

        // Update album
        $album->name = $request->name;
        $album->name_en = $request->name_en;
        $album->label = $request->label;
        $album->description = $request->description;
        $album->description_en = $request->description_en;
        $album->language_id = $request->language_id;
        $album->update();

        return redirect()->route('admin_album_show')->with('success', 'Album is updated successfully.');
    }

    public function delete($id)
    {
        $album = Album::findOrFail($id);

        // Delete album photo
        if(file_exists(public_path('uploads/albums/'.$album->photo)) && $album->photo != '') {
            unlink(public_path('uploads/albums/'.$album->photo));
        }

        // Delete all photos in this album
        foreach($album->photos as $photo) {
            if(file_exists(public_path('uploads/'.$photo->photo)) && $photo->photo != '') {
                unlink(public_path('uploads/'.$photo->photo));
            }
            $photo->delete();
        }

        $album->delete();

        return redirect()->route('admin_album_show')->with('success', 'Album is deleted successfully.');
    }
}
