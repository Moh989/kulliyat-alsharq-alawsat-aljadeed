<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Post, Depart, Photo, Video, SubCategory, InstitutionalResource, ContentChangeRequest, ContentRevision};

class AdminHomeController extends Controller
{
    public function index()
    {
        if(in_array(auth('admin')->user()?->user_type,['publisher','auditor'],true))return redirect()->route('admin_editorial');
        $isAdmin = auth('admin')->user()->user_type === 'admin';
        $statistics = $isAdmin ? [
            ['label'=>'الأخبار والإعلانات', 'value'=>Post::count(), 'icon'=>'fa-newspaper', 'route'=>'admin_post_show'],
            ['label'=>'تشكيلات الكلية', 'value'=>Depart::count(), 'icon'=>'fa-university', 'route'=>'admin_depart_show'],
            ['label'=>'البروفايلات الأكاديمية', 'value'=>InstitutionalResource::where('kind','faculty')->count(), 'icon'=>'fa-user-graduate', 'route'=>'admin_faculty'],
            ['label'=>'طلبات تنتظر المراجعة', 'value'=>ContentChangeRequest::where('status','pending')->count(), 'icon'=>'fa-inbox', 'route'=>'admin_editorial_requests', 'parameters'=>['status'=>'pending']],
        ] : [
            ['label'=>'الأخبار والإعلانات', 'value'=>Post::count(), 'icon'=>'fa-newspaper', 'route'=>'admin_post_show'],
            ['label'=>'الصور', 'value'=>Photo::count(), 'icon'=>'fa-camera', 'route'=>'admin_photo_show'],
            ['label'=>'الفيديوهات', 'value'=>Video::count(), 'icon'=>'fa-video', 'route'=>'admin_video_show'],
            ['label'=>'تصنيفات الأخبار', 'value'=>SubCategory::count(), 'icon'=>'fa-tags', 'route'=>'admin_post_show'],
        ];
        $recentRevisions = $isAdmin ? ContentRevision::orderByDesc('id')->limit(5)->get() : collect();
        $adminNavigation = \App\Support\AdminNavigation::groups(auth('admin')->user()->user_type, auth('admin')->user()->depart_id);
        return view('admin.home', compact('statistics', 'recentRevisions', 'isAdmin', 'adminNavigation'));
    }
}
