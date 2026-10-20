<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers that tell the browser what it may not do with our pages: guess file types, show them inside another site's frame
 * (clickjacking on checkout and login), leak full addresses to other sites, or use the camera, microphone or location.
 * Nothing of ours is meant to be framed (the only frames are other people's videos and payment pages inside ours).
 *
 * Not set here: a full Content-Security-Policy. Themes, Meta Pixel and payment providers load scripts and fonts from several
 * places, so a policy strict enough to matter needs to be built and tested against each of them first.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "frame-ancestors 'none'",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), usb=()',
        ] as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Only over HTTPS and only in production: on a local address a pinned HTTPS rule would lock developers out.
        if ($request->isSecure() && app()->isProduction() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
