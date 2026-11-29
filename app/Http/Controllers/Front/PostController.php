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
use App\Models\Post;
use App\Models\Tag;
use App\Models\Admin;
use App\Models\Author;
use App\Helper\Helpers;

class PostController extends Controller
{
    public function attachment($id)
    {
        $post=Post::findOrFail($id);$path=$post->attachment;
        abort_unless($path&&preg_match('~^post-attachments/[A-Za-z0-9._-]+$~',$path)&&\Storage::disk('local')->exists($path),404);
        return \Storage::disk('local')->download($path,$post->attachment_name?:basename($path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    public function detail($id)
    {
        Helpers::read_json();
        
        $tag_data = Tag::where('post_id',$id)->get();

        $post_detail = Post::with('rSubCategory')->where('id',$id)->firstOrFail();
        if($post_detail->author_id == 0)
        {
            $user_data = Admin::where('id',$post_detail->admin_id)->first();
        }
        else
        {
            $user_data = Author::where('id',$post_detail->author_id)->first();
        }

        // Update page view count
        $new_value = $post_detail->visitors+1;
        $post_detail->visitors = $new_value;
        $post_detail->update();

       $related_post_array = Post::with('rSubCategory')
        ->where('sub_category_id', $post_detail->sub_category_id)
        ->orderBy('id', 'desc')
        ->limit(10)
        ->get();

        return view('front.post_detail', compact('post_detail', 'user_data', 'tag_data','related_post_array'));
    }
}
