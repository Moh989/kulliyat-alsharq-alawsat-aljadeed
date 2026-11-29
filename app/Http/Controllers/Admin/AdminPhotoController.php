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
use App\Models\Photo;
use App\Models\Album;
use App\Models\Language;
use App\Services\ImageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminPhotoController extends Controller
{
    protected $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }

    public function index()
    {
        $photos = Photo::with(['rLanguage', 'album'])->orderBy('id', 'desc')->get();
        return view('admin.photo_show', compact('photos'));
    }
    
    public function show()
    {
        return $this->index();
    }

    public function create()
    {
        $languages = Language::orderBy('id', 'asc')->get();
        $albums = Album::with('rLanguage')->orderBy('name', 'asc')->get();
        return view('admin.photo_create', compact('languages', 'albums'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,gif',
            'caption_en' => 'nullable|string|max:500',
            'language_id' => 'required'
        ]);

        // Handle photo upload with compression
        $photo_path = '';
        if($request->hasFile('photo')) {
            $profile = $this->imageService->getCompressionProfile('default');
            
            // If this is an album photo, also create a thumbnail
            if($request->album_id) {
                $paths = $this->imageService->compressAndSaveWithThumbnails(
                    $request->file('photo'),
                    'uploads',
                    $profile['quality'],
                    [
                        'thumbnail' => [300, 300]
                    ]
                );
                $photo_path = basename($paths['original']);
            } else {
                $photo_path = $this->imageService->compressAndSave(
                    $request->file('photo'),
                    'uploads',
                    $profile['quality'],
                    $profile['max_width'],
                    $profile['max_height']
                );
                $photo_path = basename($photo_path);
            }
        }

        // Create photo
        $photo = new Photo();
        $photo->photo = $photo_path;
        $photo->caption = $request->caption;
        $photo->caption_en = $request->caption_en;
        $photo->language_id = $request->language_id;
        $photo->album_id = $request->album_id;
        $photo->save();

        return redirect()->route('admin_photo_show')->with('success', 'Photo is added successfully.');
    }

    public function edit($id)
    {
        $photo_data = Photo::findOrFail($id);
        $languages = Language::orderBy('id', 'asc')->get();
        $albums = Album::with('rLanguage')->orderBy('name', 'asc')->get();
        return view('admin.photo_edit', compact('photo_data', 'languages', 'albums'));
    }

    public function update(Request $request, $id)
    {
        $photo_data = Photo::findOrFail($id);

        $request->validate([
            'caption_en' => 'nullable|string|max:500',
            'language_id' => 'required'
        ]);

        // Handle photo upload with compression
        if($request->hasFile('photo')) {
            $request->validate([
                'photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            // Delete old photo
            if(file_exists(public_path('uploads/'.$photo_data->photo)) && $photo_data->photo != '') {
                unlink(public_path('uploads/'.$photo_data->photo));
            }

            $profile = $this->imageService->getCompressionProfile('default');
            
            // If this is an album photo, also create a thumbnail
            if($request->album_id) {
                $paths = $this->imageService->compressAndSaveWithThumbnails(
                    $request->file('photo'),
                    'uploads',
                    $profile['quality'],
                    [
                        'thumbnail' => [300, 300]
                    ]
                );
                $photo_data->photo = basename($paths['original']);
            } else {
                $path = $this->imageService->compressAndSave(
                    $request->file('photo'),
                    'uploads',
                    $profile['quality'],
                    $profile['max_width'],
                    $profile['max_height']
                );
                $photo_data->photo = basename($path);
            }
        }

        // Update photo
        $photo_data->caption = $request->caption;
        $photo_data->caption_en = $request->caption_en;
        $photo_data->language_id = $request->language_id;
        $photo_data->album_id = $request->album_id;
        $photo_data->update();

        return redirect()->route('admin_photo_show')->with('success', 'Photo is updated successfully.');
    }

    public function delete($id)
    {
        $photo_data = Photo::findOrFail($id);

        // Delete photo file
        if(file_exists(public_path('uploads/'.$photo_data->photo)) && $photo_data->photo != '') {
            unlink(public_path('uploads/'.$photo_data->photo));
        }

        // Check for thumbnail and delete if exists
        $filename = pathinfo($photo_data->photo, PATHINFO_FILENAME);
        $extension = pathinfo($photo_data->photo, PATHINFO_EXTENSION);
        $thumbnail = $filename . '_thumbnail.' . $extension;
        
        if(file_exists(public_path('uploads/'.$thumbnail))) {
            unlink(public_path('uploads/'.$thumbnail));
        }

        $photo_data->delete();

        return redirect()->route('admin_photo_show')->with('success', 'Photo is deleted successfully.');
    }
    
    /**
     * Show photos for a specific album
     */
    public function albumPhotos($id)
    {
        $album = Album::findOrFail($id);
        $photos = Photo::where('album_id', $id)->orderBy('id', 'desc')->get();
        return view('admin.album_photos', compact('album', 'photos'));
    }
    
    /**
     * Bulk upload photos to an album
     */
    public function bulkUpload($album_id)
    {
        $album = Album::findOrFail($album_id);
        $languages = Language::orderBy('id', 'asc')->get();
        return view('admin.photo_bulk_upload', compact('album', 'languages'));
    }
    
    /**
     * Process bulk upload
     */
    public function bulkUploadSubmit(Request $request, $album_id)
    {
        $request->validate([
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,gif',
            'caption_en' => 'nullable|string|max:500',
            'language_id' => 'required'
        ]);
        
        $album = Album::findOrFail($album_id);
        $profile = $this->imageService->getCompressionProfile('default');
        
        if($request->hasFile('photos')) {
            foreach($request->file('photos') as $photo_file) {
                // Create thumbnails for album photos
                $paths = $this->imageService->compressAndSaveWithThumbnails(
                    $photo_file,
                    'uploads',
                    $profile['quality'],
                    [
                        'thumbnail' => [300, 300]
                    ]
                );
                
                // Create photo record
                $photo = new Photo();
                $photo->photo = basename($paths['original']);
                $photo->caption = $request->caption ?? $album->name;
                $photo->caption_en = $request->caption_en ?? $album->name_en;
                $photo->language_id = $request->language_id;
                $photo->album_id = $album_id;
                $photo->save();
            }
        }
        
        return redirect()->route('admin_album_photos', $album_id)->with('success', 'Photos uploaded successfully.');
    }

    /**
     * Get albums for a specific language
     */
    public function getAlbumsByLanguage($language_id)
    {
        $albums = Album::where('language_id', $language_id)
            ->orderBy('name', 'asc')
            ->get(['id', 'name']);
            
        return response()->json($albums);
    }

    /**
     * Compress all existing photos
     */
    public function compressAllPhotos()
    {
        try {
            // Use the optimizeExistingImages method from ImageService
            $count = $this->imageService->optimizeExistingImages('uploads', null, function() {
                // Optional callback after each image is processed
            });
            
            return redirect()->back()->with('success', $count . ' photos have been compressed successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error compressing photos: ' . $e->getMessage());
        }
    }
}
