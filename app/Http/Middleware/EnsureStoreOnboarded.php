<?php

namespace App\Http\Middleware;

use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreOnboarded
{
    /**
     * Send users who have not finished onboarding to the onboarding flow,
     * and expose their current store to the rest of the request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->user()?->currentStore();

        if (! $store) {
            return to_route('onboarding.show');
        }

        $request->attributes->set('store', $store);
        app(CurrentStore::class)->set($store);

        return $next($request);
    }
}
