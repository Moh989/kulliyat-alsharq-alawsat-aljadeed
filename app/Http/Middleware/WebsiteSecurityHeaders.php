<?php

namespace App\Http\Middleware;

use Closure;

class WebsiteSecurityHeaders
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure() && app()->environment('production')) $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        if ($request->is('admin*', 'author*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } else {
            $chat=$request->routeIs('home') && \App\Support\SiteContent::chatEnabled();
            $scripts=$chat?' https://*.tawk.to https://cdn.jsdelivr.net':'';
            $frames=$chat?" 'self' https://*.tawk.to":'';
            $connections=$chat?' https://*.tawk.to wss://*.tawk.to https://*.tawk.help https://tawk.link':'';
            $forms=$chat?' https://*.tawk.to':'';
            $extras=$chat?"; media-src 'self' data: blob: https://*.tawk.to https://tawk.link; worker-src 'self' blob:":($request->routeIs('institution_resource')?"; worker-src 'self'":'');
            $response->headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; script-src 'self' 'unsafe-inline' https://www.youtube.com https://s.ytimg.com{$scripts}; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:".($chat?' blob:':'')."; font-src 'self' data: https:; frame-src https://www.youtube.com https://www.youtube-nocookie.com https://maps.google.com https://www.google.com{$frames}; connect-src 'self' https://www.youtube.com https://www.youtube-nocookie.com{$connections}; form-action 'self' https://erp.meuc.edu.iq https://academic.meuc.edu.iq{$forms}{$extras}");
            if (app()->environment('local')) $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }
}
