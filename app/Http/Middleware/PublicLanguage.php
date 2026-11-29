<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;

class PublicLanguage
{
    public function handle($request, Closure $next)
    {
        if (!$request->is('admin*', 'author*')) {
            $languages = Language::pluck('short_name')->all();
            $requested = $request->query('lang');
            $current = session('session_short_name');
            if (is_string($requested) && in_array($requested, $languages, true)) $current = $requested;
            if (!is_string($current) || !in_array($current, $languages, true)) {
                $current = $request->getPreferredLanguage(array_values(array_intersect(['ar', 'en'], $languages)))
                    ?: Language::where('is_default', 'Yes')->value('short_name');
            }
            session()->put('session_short_name', $current);
            app()->setLocale($current);
        }
        return $next($request);
    }
}
