<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers every page gets: no framing by other sites (clickjacking on one-click
 * dashboard actions), no MIME sniffing, a short referrer, no camera or location
 * access, and HSTS over HTTPS. Files under /storage are served by the web server:
 * set nosniff there too (docs/04-technology-stack.md).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Content-Security-Policy', "frame-ancestors 'self'", false);
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        // Voice notes in the order chat need the microphone, for this site only. The whole dashboard
        // gets it, because wire:navigate keeps the policy of the page the visit started on.
        $microphone = $request->is('dashboard', 'dashboard/*') && setting('exchange.voice_notes') ? 'microphone=(self)' : 'microphone=()';
        $headers->set('Permissions-Policy', "camera=(), {$microphone}, geolocation=(), payment=()", false);
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }
}
