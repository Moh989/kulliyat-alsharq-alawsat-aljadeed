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
use App\Models\Post;
use Auth;

class AuthorHomeController extends Controller
{
    public function index()
    {
        $total_news = Post::where('author_id',Auth::guard('author')->user()->id)->count();
        return view('author.home', compact('total_news'));
    }
}
