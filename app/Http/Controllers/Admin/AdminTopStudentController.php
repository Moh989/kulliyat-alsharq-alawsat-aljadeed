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
use App\Models\TopStudent;
use App\Models\Depart;
use App\Services\ImageService;

class AdminTopStudentController extends Controller
{
    protected $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }

    public function show()
    {
        $students = TopStudent::with('rDepart')->orderBy('academic_year', 'desc')->orderBy('rank', 'asc')->get();
        $academic_years = TopStudent::select('academic_year')->distinct()->orderBy('academic_year', 'desc')->pluck('academic_year');
        return view('admin.top_student_show', compact('students', 'academic_years'));
    }

    public function create()
    {
        $departs = Depart::orderBy('id', 'asc')->get();
        $academic_years = TopStudent::select('academic_year')->distinct()->orderBy('academic_year', 'desc')->pluck('academic_year');
        return view('admin.top_student_create', compact('departs', 'academic_years'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_name' => 'required',
            'academic_year' => ['nullable','string','max:30','regex:/^\d{4}[-\/]\d{4}$/'],
            'rank' => 'nullable|integer|min:1',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:5120',
            'gpa' => 'nullable|numeric|min:0|max:100',
        ]);

        $photo_path = '';
        if ($request->hasFile('photo')) {
            $profile = $this->imageService->getCompressionProfile('default');
            $photo_path = $this->imageService->compressAndSave(
                $request->file('photo'),
                'uploads/top_students',
                $profile['quality'],
                $profile['max_width'],
                $profile['max_height']
            );
            $photo_path = basename($photo_path);
        }

        $student = new TopStudent();
        $student->student_name = $request->student_name;
        $student->student_name_en = $request->student_name_en;
        $student->photo = $photo_path;
        $student->academic_year = $request->academic_year ?: '';
        $student->department = $request->department;
        $student->department_en = $request->department_en;
        $student->rank = $request->filled('rank') ? (int) $request->rank : 0;
        $student->gpa = $request->gpa;
        $student->notes = $request->notes;
        $student->depart_id = $request->depart_id;
        $student->save();

        return redirect()->route('admin_top_student_show')->with('success', 'تم اضافة الطالب بنجاح');
    }

    public function edit($id)
    {
        $student = TopStudent::findOrFail($id);
        $departs = Depart::orderBy('id', 'asc')->get();
        $academic_years = TopStudent::select('academic_year')->distinct()->orderBy('academic_year', 'desc')->pluck('academic_year');
        return view('admin.top_student_edit', compact('student', 'departs', 'academic_years'));
    }

    public function update(Request $request, $id)
    {
        $student = TopStudent::findOrFail($id);

        $request->validate([
            'student_name' => 'required',
            'academic_year' => ['nullable','string','max:30','regex:/^\d{4}[-\/]\d{4}$/'],
            'rank' => 'nullable|integer|min:1',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:5120',
            'gpa' => 'nullable|numeric|min:0|max:100',
        ]);

        if ($request->hasFile('photo')) {
            // Delete old photo
            if (!empty($student->photo) && file_exists(public_path('uploads/top_students/' . $student->photo))) {
                unlink(public_path('uploads/top_students/' . $student->photo));
            }

            $profile = $this->imageService->getCompressionProfile('default');
            $photo_path = $this->imageService->compressAndSave(
                $request->file('photo'),
                'uploads/top_students',
                $profile['quality'],
                $profile['max_width'],
                $profile['max_height']
            );
            $student->photo = basename($photo_path);
        }

        $student->student_name = $request->student_name;
        $student->student_name_en = $request->student_name_en;
        $student->academic_year = $request->academic_year ?: '';
        $student->department = $request->department;
        $student->department_en = $request->department_en;
        $student->rank = $request->filled('rank') ? (int) $request->rank : 0;
        $student->gpa = $request->gpa;
        $student->notes = $request->notes;
        $student->depart_id = $request->depart_id;
        $student->update();

        return redirect()->route('admin_top_student_show')->with('success', 'تم تحديث بيانات الطالب بنجاح');
    }

    public function delete($id)
    {
        $student = TopStudent::findOrFail($id);

        if (!empty($student->photo) && file_exists(public_path('uploads/top_students/' . $student->photo))) {
            unlink(public_path('uploads/top_students/' . $student->photo));
        }

        $student->delete();

        return redirect()->route('admin_top_student_show')->with('success', 'تم حذف الطالب بنجاح');
    }
}
