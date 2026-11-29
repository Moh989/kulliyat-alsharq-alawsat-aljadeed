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
use App\Models\Language;

class LanguageController extends Controller
{
    public function switch_language(Request $request)
    {
        $data = $request->validate(['short_name' => ['required', 'string', 'exists:languages,short_name']]);
        session()->put('session_short_name', $data['short_name']);
        $previous = parse_url(url()->previous());
        $path = ($previous['host'] ?? $request->getHost()) === $request->getHost() ? ($previous['path'] ?? '/') : '/';
        parse_str($previous['query'] ?? '', $query);
        $query['lang'] = $data['short_name'];
        return redirect()->to(url($path).'?'.http_build_query($query));
    }
}
