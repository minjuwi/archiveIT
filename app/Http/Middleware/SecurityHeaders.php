<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Standard browser protections on every response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');                  // never guess a file's type (an upload stays a PDF)
        $h->set('X-Frame-Options', 'SAMEORIGIN');                       // other sites cannot frame our pages (clickjacking); our PDF viewer still can
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');  // other sites see only the domain, not full addresses
        $h->set('Permissions-Policy', 'geolocation=(), microphone=(), payment=(), usb=()');
        if (str_contains((string) $h->get('Content-Type'), 'text/html')) {
            // Pages only: no framing by other sites, no <base> hijacking, forms may only post back to this site.
            $h->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }
        if ($request->hasSession() && $request->user()) {
            // Signed-in pages: the browser keeps no copy, so Back after signing out cannot show them again.
            $h->set('Cache-Control', 'no-store, private');
        }
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000'); // browsers stick to https for a year
        }
        $h->remove('X-Powered-By');
        header_remove('X-Powered-By'); // PHP adds its version here outside the response object

        return $response;
    }
}
