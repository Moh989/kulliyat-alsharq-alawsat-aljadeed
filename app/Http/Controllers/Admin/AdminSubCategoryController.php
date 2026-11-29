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
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Validation\Rule;

class AdminSubCategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth('admin')->user()?->user_type === 'admin', 403);
            return $next($request);
        });
    }

    public function show()
    {
        $sub_categories = SubCategory::with('rCategory','rLanguage')->orderBy('sub_category_order','asc')->get();
        return view('admin.sub_category_show', compact('sub_categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('category_order','asc')->get();
        return view('admin.sub_category_create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'sub_category_name' => 'required',
            'sub_category_name_en' => 'required',
            'sub_category_order' => 'required',
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'language_id' => ['required', 'integer', 'exists:languages,id'],
            'home_section' => ['sometimes', Rule::in(['news', 'announcements'])],
        ]);

        $sub_category = new SubCategory();
        $sub_category->sub_category_name = $request->sub_category_name;
        $sub_category->sub_category_name_en = $request->sub_category_name_en;
        $sub_category->show_on_menu = $request->show_on_menu;
        $sub_category->show_on_home = $request->show_on_home;
        $sub_category->home_section = $request->input('home_section', 'news');
        $sub_category->sub_category_order = $request->sub_category_order;
        $sub_category->category_id = $request->category_id;
        $sub_category->language_id = $request->language_id;
        $sub_category->save();

        return redirect()->route('admin_sub_category_show')->with('success', 'Data is added successfully.');
    }

    public function edit($id)
    {
        $categories = Category::orderBy('category_order','asc')->get();
        $sub_category_single = SubCategory::where('id',$id)->first();
        return view('admin.sub_category_edit', compact('categories','sub_category_single'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'sub_category_name' => 'required',
            'sub_category_name_en' => 'required',
            'sub_category_order' => 'required',
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'language_id' => ['required', 'integer', 'exists:languages,id'],
            'home_section' => ['sometimes', Rule::in(['news', 'announcements'])],
        ]);

        $sub_category = SubCategory::where('id',$id)->first();
        $sub_category->sub_category_name = $request->sub_category_name;
        $sub_category->sub_category_name_en = $request->sub_category_name_en;
        $sub_category->show_on_menu = $request->show_on_menu;
        $sub_category->show_on_home = $request->show_on_home;
        $sub_category->home_section = $request->input('home_section', $sub_category->home_section ?: 'news');
        $sub_category->sub_category_order = $request->sub_category_order;
        $sub_category->category_id = $request->category_id;
        $sub_category->language_id = $request->language_id;
        $sub_category->update();

        return redirect()->route('admin_sub_category_show')->with('success', 'Data is updated successfully.');
    }

    public function delete($id)
    {
        $sub_category_single = SubCategory::where('id',$id)->first();
        $sub_category_single->delete();

        return redirect()->route('admin_sub_category_show')->with('success', 'Data is deleted successfully.');
    }
}
