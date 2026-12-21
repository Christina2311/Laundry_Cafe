<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds basic browser protections to every page.
 *
 * - Blocks the system from being shown inside another site's frame.
 * - Stops browsers from guessing file types.
 * - Keeps full page addresses from being sent to other sites.
 * - Turns off camera, microphone and location, which the system never uses.
 * - Content Security Policy: no plugins, forms only post back to this system,
 *   and no other site can change the page's base address or frame it.
 * - Tells browsers to use HTTPS only, once the system is served over HTTPS.
 * - Asks search engines not to list any page (the system is online but private).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
        );

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
