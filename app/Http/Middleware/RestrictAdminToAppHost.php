<?php

namespace App\Http\Middleware;

use App\Support\Hosts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Merchant domains serve storefront routes only. Login, the admin and every
 * other app route answer 404 there, so a store domain never exposes the app.
 */
class RestrictAdminToAppHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Hosts::isAppHost($request->getHost())) {
            return $next($request);
        }

        $route = $request->route();
        $name = (string) $route?->getName();

        $allowed = str_starts_with($name, 'storefront.') || str_starts_with($name, 'internal.') || $request->is('up');

        abort_unless($allowed, 404);

        return $next($request);
    }
}
