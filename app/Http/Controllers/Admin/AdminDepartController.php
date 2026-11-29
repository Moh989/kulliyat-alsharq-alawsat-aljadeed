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
use App\Models\Depart;
use Illuminate\Support\Facades\Auth;

class AdminDepartController extends Controller
{
    public function show()
    {
        // جلب الأقسام الرئيسية (بدون أب) مع أبنائهم بشكل متداخل
        $departs = Depart::whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('id', 'asc')
            ->get();
        
        // جلب كل الأقسام أيضاً للعرض في الجدول
        $allDeparts = Depart::with('parent')->orderBy('id', 'asc')->get();
        
        return view('admin.depart_show', compact('departs', 'allDeparts'));
    }

    public function create()
    {
        $departs = Depart::orderBy('depart_title', 'asc')->get();
        $types = Depart::getTypes();
        $categories = Depart::getCategories();
        return view('admin.depart_create', compact('departs', 'types', 'categories'));
    }

    public function store(Request $request)
    {
        $this->validateHierarchy($request);

        $depart = new Depart();

        $depart->depart_title = $request->depart_title;
        $depart->depart_title_en = $request->depart_title_en;
        $depart->depart_type = $request->depart_type;
        $depart->depart_category = $request->depart_category;
        $depart->parent_id = $request->parent_id ?: null;
        $depart->page_mission = $request->page_mission;
        $depart->page_mission_en = $request->page_mission_en;
        
        $depart->save();

        return redirect()->route('admin_depart_show')->with('success', 'تم اضافة البيانات بنجاح.');
    }

    public function edit($id)
    {
        $depart_single = Depart::where('id', $id)->first();
        $departs = Depart::where('id', '!=', $id)->orderBy('depart_title', 'asc')->get();
        $types = Depart::getTypes();
        $categories = Depart::getCategories();
        return view('admin.depart_edit', compact('depart_single', 'departs', 'types', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $depart = Depart::findOrFail($id);
        if (Auth::guard('admin')->user()->user_type == 'admin') $this->validateHierarchy($request, $depart);
        if (Auth::guard('admin')->user()->user_type == 'admin') {
            $depart->depart_title = $request->depart_title;
            $depart->depart_title_en = $request->depart_title_en;
            $depart->depart_type = $request->depart_type;
            $depart->depart_category = $request->depart_category;
            $depart->parent_id = $request->parent_id ?: null;
        }
        
        $depart->page_mission = $request->page_mission;
        $depart->page_mission_en = $request->page_mission_en;
        $depart->update();

        return redirect()->route('admin_depart_show')->with('success', 'تم تحديث البيانات بنجاح.');
    }

    private function validateHierarchy(Request $request, ?Depart $current = null): void
    {
        $request->validate([
            'depart_title' => ['required', 'string', 'max:255'],
            'depart_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(Depart::getTypes()))],
            'depart_category' => ['required', \Illuminate\Validation\Rule::in(array_keys(Depart::getCategories()))],
            'parent_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($request, $current) {
                $parent = Depart::find($value);
                if (!$parent) { $fail('القسم الرئيسي المحدد غير موجود.'); return; }
                $allowed = Depart::getAllowedParentTypes()[$request->input('depart_type')] ?? [];
                if (!in_array($parent->depart_type, $allowed, true)) { $fail('نوع التشكيل الرئيسي لا يناسب نوع القسم المحدد.'); return; }
                if ($parent->depart_category !== $request->input('depart_category')) { $fail('اختر تبعية من التصنيف نفسه: إداري أو أكاديمي.'); return; }
                $seen = [];
                for ($node = $parent; $node; $node = $node->parent) {
                    if (($current && (int)$node->id === (int)$current->id) || isset($seen[$node->id])) {
                        $fail('لا يمكن ربط القسم بنفسه أو بأحد الأقسام التابعة له.'); return;
                    }
                    $seen[$node->id] = true;
                }
            }],
        ]);
    }

    public function delete($id)
    {
        $category_single = Depart::where('id', $id)->first();
        $category_single->delete();

        // Drop the department's home-page photo and settings (استوديو الأقسام) with it.
        \App\Support\HomeDepartments::change(function ($settings) use ($id) {
            $key = (string) (int) $id;
            if (isset($settings['items'][$key])) {
                \App\Support\HomeDepartments::deleteImages($settings['items'][$key]);
                unset($settings['items'][$key]);
            }
            $settings['order'] = array_values(array_diff($settings['order'], [(int) $id]));
            return $settings;
        });

        return redirect()->route('admin_depart_show')->with('success', 'تم حذف البيانات بنجاح.');
    }

    /**
     * API endpoint لجلب الأقسام المسموح بها كأب حسب النوع المختار
     */
    public function getParentsByType(Request $request)
    {
        $type = $request->type;
        $excludeId = $request->exclude_id;
        
        $allowedParentTypes = Depart::getAllowedParentTypes();
        $parentTypes = $allowedParentTypes[$type] ?? [];
        
        $query = Depart::whereIn('depart_type', $parentTypes)->orderBy('depart_title', 'asc');
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        $parents = $query->get(['id', 'depart_title', 'depart_type']);
        
        return response()->json($parents);
    }
}
