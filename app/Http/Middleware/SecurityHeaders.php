<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for every web response. The same values are set in
 * public/.htaccess (Apache) and docker/Caddyfile for files served without PHP.
 */
class SecurityHeaders
{
    /**
     * Scripts only from this origin: no inline <script>, no on* handlers and no eval
     * (the app uses Alpine's CSP build). Inline style attributes are allowed.
     */
    public const CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
        ."img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; media-src 'self'; "
        ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // The Vite dev server serves scripts from another origin; the CSP is only
        // skipped while it is running locally.
        if (! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', self::CSP.($request->isSecure() ? '; upgrade-insecure-requests' : ''));
        }

        // Two years. No "preload": the site lives on alwaysdata.net, which we do not own.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
        }

        return $response;
    }
}
