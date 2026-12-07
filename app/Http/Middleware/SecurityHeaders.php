<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $scriptSources = ["'self'"];
        $styleSources = ["'self'", "'unsafe-inline'"];
        $connectSources = ["'self'"];

        if (config('app.env') === 'local') {
            $scriptSources[] = "'unsafe-inline'";
            $scriptSources[] = 'http://localhost:15173';
            $styleSources[] = 'http://localhost:15173';
            $connectSources[] = 'http://localhost:15173';
            $connectSources[] = 'ws://localhost:15173';
        }

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            'base-uri \'self\'',
            'form-action \'self\'',
            'frame-ancestors \'none\'',
            'object-src \'none\'',
            'script-src '.implode(' ', $scriptSources),
               'style-src '.implode(' ', $styleSources),
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            'connect-src '.implode(' ', $connectSources),
            "worker-src 'self' blob:",
        ]));
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isMethod('GET') && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
