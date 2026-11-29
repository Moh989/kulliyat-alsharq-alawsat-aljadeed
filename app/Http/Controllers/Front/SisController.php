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
use App\Models\Photo;
use App\Models\Language;
use App\Helper\Helpers;
use App\Models\Depart;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Pagination\LengthAwarePaginator;

class SisController extends Controller
{
    public function index($id)
    {
        Helpers::read_json();

        if (!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default', 'Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }
        $current_language_id = Language::where('short_name', $current_short_name)->first()->id;
        $depart_data = Depart::where('depart_category','educational')->findOrFail($id);

        // Get pagination parameters from URL
        $currentPage = max(1,min(10000,(int)request()->get('page', 1)));
        $perPage = max(1,min(100,(int)request()->get('limit_length', 20))); // Default items per page to 20

        // Retrieve filter parameters
        $stage = request()->get('stage', null);
        $study_type = request()->get('study_type', null);
        $graduated = request()->get('graduated', null);

        // Validate and sanitize filter parameters
        $valid_stages = range(1, 6);
        if (!in_array($stage, $valid_stages)) {
            $stage = null;
        }

        $valid_study_types = ['صباحي', 'مسائي'];
        if (!in_array($study_type, $valid_study_types)) {
            $study_type = null;
        }

        $valid_graduated = ['0', '1'];
        if (!in_array($graduated, $valid_graduated)) {
            $graduated = null;
        }

        $api_students_data = [];
        $api_students_count = 0;
        $depart_name = $current_short_name==='en' ? ($depart_data->depart_title_en ?: $depart_data->depart_title) : $depart_data->depart_title;

        $isolatedPreview = app()->environment('local') && config('meuc.local_preview');
        if (!$isolatedPreview && config('meuc.erp_token')) try {
            // Prepare query parameters
            $queryParams = array_filter([
                'department' => $depart_data->depart_title,
                'limit_length' => $perPage,
                'limit_start' => ($currentPage - 1) * $perPage,
                'stage' => $stage,
                'study_type' => $study_type,
                'graduated' => $graduated,
            ]);

            // Send a GET request with the Authorization header and pagination parameters
            $api_students_response = Http::withHeaders([
                'Authorization' => 'token '.config('meuc.erp_token'),
            ])->timeout(5)
            ->get('https://erp.meuc.edu.iq/api/method/department_students_details', $queryParams);

            // Check if the request was successful
            if ($api_students_response->successful() && !empty($api_students_response->json('data'))) {
                $api_students_data = $api_students_response->json('data')['students'];
                $api_students_count = $api_students_response->json('data')['students_count'];
            }
        } catch (RequestException | \Illuminate\Http\Client\ConnectionException $e) {
            // Handle connection error
        }

        // Create a paginator instance
        $students = new LengthAwarePaginator(
            $api_students_data,
            $api_students_count,
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return view('front.sis', compact('students', 'current_short_name', 'depart_name', 'stage', 'study_type', 'graduated'));
    }

}
