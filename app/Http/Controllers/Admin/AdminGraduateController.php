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
use App\Models\Graduate;
use App\Imports\GraduatesImport;
use Maatwebsite\Excel\Facades\Excel;

class AdminGraduateController extends Controller
{
    public function show(Request $request)
    {
        $query = Graduate::query();

        // Search filters
        if ($request->filled('search')) {
            $query->where('grad_name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('grad_depart')) {
            $query->where('grad_depart', $request->grad_depart);
        }
        if ($request->filled('accept_year')) {
            $query->where('accept_year', $request->accept_year);
        }
        if ($request->filled('study_type')) {
            $query->where('study_type', $request->study_type);
        }

        $graduates = $query->orderBy('grad_id', 'desc')->paginate(50);
        $graduates->appends($request->all());

        // Get distinct values for filters
        $departments = Graduate::select('grad_depart')->distinct()->whereNotNull('grad_depart')->orderBy('grad_depart')->pluck('grad_depart');
        $years = Graduate::select('accept_year')->distinct()->whereNotNull('accept_year')->orderBy('accept_year', 'desc')->pluck('accept_year');
        $study_types = Graduate::select('study_type')->distinct()->whereNotNull('study_type')->orderBy('study_type')->pluck('study_type');

        return view('admin.graduate_show', compact('graduates', 'departments', 'years', 'study_types'));
    }

    public function create()
    {
        $departments = Graduate::select('grad_depart')->distinct()->whereNotNull('grad_depart')->orderBy('grad_depart')->pluck('grad_depart');
        $years = Graduate::select('accept_year')->distinct()->whereNotNull('accept_year')->orderBy('accept_year', 'desc')->pluck('accept_year');
        return view('admin.graduate_create', compact('departments', 'years'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'grad_name' => 'required|string|max:255',
            'grad_depart' => 'nullable|string|max:255',
            'study_type' => 'nullable|string|max:100',
            'trial' => 'nullable|string|max:100',
            'aveg' => 'nullable|numeric|min:0|max:100',
            'accept_year' => 'nullable|string|max:50',
        ]);

        $graduate = new Graduate();
        $graduate->grad_id = (Graduate::max('grad_id') ?? 0) + 1;
        $graduate->grad_name = $request->grad_name;
        $graduate->grad_depart = $request->grad_depart;
        $graduate->study_type = $request->study_type;
        $graduate->trial = $request->trial;
        $graduate->aveg = $request->aveg;
        $graduate->accept_year = $request->accept_year;
        $graduate->save();

        return redirect()->route('admin_graduate_show')->with('success', 'تم إضافة الخريج بنجاح');
    }

    public function edit($id)
    {
        $graduate = Graduate::where('grad_id', $id)->firstOrFail();
        $departments = Graduate::select('grad_depart')->distinct()->whereNotNull('grad_depart')->orderBy('grad_depart')->pluck('grad_depart');
        $years = Graduate::select('accept_year')->distinct()->whereNotNull('accept_year')->orderBy('accept_year', 'desc')->pluck('accept_year');
        return view('admin.graduate_edit', compact('graduate', 'departments', 'years'));
    }

    public function update(Request $request, $id)
    {
        $graduate = Graduate::where('grad_id', $id)->firstOrFail();

        $request->validate([
            'grad_name' => 'required|string|max:255',
            'grad_depart' => 'nullable|string|max:255',
            'study_type' => 'nullable|string|max:100',
            'trial' => 'nullable|string|max:100',
            'aveg' => 'nullable|numeric|min:0|max:100',
            'accept_year' => 'nullable|string|max:50',
        ]);

        $graduate->grad_name = $request->grad_name;
        $graduate->grad_depart = $request->grad_depart;
        $graduate->study_type = $request->study_type;
        $graduate->trial = $request->trial;
        $graduate->aveg = $request->aveg;
        $graduate->accept_year = $request->accept_year;
        $graduate->update();

        return redirect()->route('admin_graduate_show')->with('success', 'تم تحديث بيانات الخريج بنجاح');
    }

    public function delete($id)
    {
        $graduate = Graduate::where('grad_id', $id)->firstOrFail();
        $graduate->delete();

        return redirect()->route('admin_graduate_show')->with('success', 'تم حذف الخريج بنجاح');
    }

    /**
     * Show the Excel import form
     */
    public function import_form()
    {
        return view('admin.graduate_import');
    }

    /**
     * Process the Excel file import
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            $import = new GraduatesImport();
            Excel::import($import, $request->file('excel_file'));

            $count = $import->getImportedCount();
            return redirect()->route('admin_graduate_show')->with('success', "تم استيراد {$count} خريج من ملف الاكسل بنجاح");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء الاستيراد: ' . $e->getMessage());
        }
    }

    /**
     * Download Excel template for graduates import
     */
    public function download_template()
    {
        $headers = ['الاسم', 'القسم', 'نوع الدراسة', 'الدور', 'سنة التخرج'];
        $example = ['احمد محمد علي', 'علوم الحاسوب', 'صباحي', 'الأول', '2023/2022'];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        // Write headers
        foreach ($headers as $col => $header) {
            $cell = $sheet->getCellByColumnAndRow($col + 1, 1);
            $cell->setValue($header);
            $cell->getStyle()->getFont()->setBold(true);
            $sheet->getColumnDimensionByColumn($col + 1)->setAutoSize(true);
        }

        // Write example row
        foreach ($example as $col => $value) {
            $sheet->getCellByColumnAndRow($col + 1, 2)->setValue($value);
        }

        $fileName = 'graduates_template.xlsx';
        $temp = tempnam(sys_get_temp_dir(), 'grad');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($temp);

        return response()->download($temp, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Delete all graduates (bulk)
     */
    public function delete_all()
    {
        Graduate::truncate();
        return redirect()->route('admin_graduate_show')->with('success', 'تم حذف جميع الخريجين بنجاح');
    }
}
