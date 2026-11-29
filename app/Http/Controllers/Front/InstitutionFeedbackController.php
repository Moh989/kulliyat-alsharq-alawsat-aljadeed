<?php

namespace App\Http\Controllers\Front;

use App\Helper\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Depart;
use App\Services\InstitutionalMessageService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstitutionFeedbackController extends Controller
{
    public function show(string $kind)
    {
        abort_unless(in_array($kind, ['alumni', 'employer'], true), 404);
        Helpers::read_json();
        return view('front.institution.feedback', ['kind' => $kind, 'departs' => Depart::where('depart_category', 'educational')->get()]);
    }

    public function store(Request $request, string $kind, InstitutionalMessageService $messages)
    {
        abort_unless(in_array($kind, ['alumni', 'employer'], true), 404);
        $rules = [
            'name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:40'], 'message' => ['required', 'string', 'min:5', 'max:8000'],
            'privacy_consent' => ['required', 'accepted'], 'website' => ['nullable', 'string', 'max:0'],
            'department_id' => ['nullable', 'integer', 'exists:departs,id'],
        ];
        if ($kind === 'alumni') {
            $rules['graduation_year'] = ['required', 'integer', 'between:1950,2100'];
            $rules['employment'] = ['required', Rule::in(['employed', 'self_employed', 'seeking_work', 'studying', 'other'])];
            $rules['organization'] = ['nullable', 'string', 'max:200'];
        } else {
            $rules['organization'] = ['required', 'string', 'max:200'];
            foreach (['communication', 'teamwork', 'reliability', 'problem_solving', 'digital_skills', 'academic_skills', 'practical_skills'] as $skill) $rules[$skill] = ['required', 'integer', 'between:1,5'];
        }
        $data = $request->validate($rules);
        $data['answers'] = collect($data)->except(['name', 'email', 'phone', 'message', 'privacy_consent', 'website'])->all();
        $message = $messages->receive($data, $kind);
        return redirect()->route('institution_feedback', $kind)->with('received_reference', $message->reference);
    }
}
