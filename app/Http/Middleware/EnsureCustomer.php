<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Account pages need a logged-in shopper; everyone else is sent to the store's login page. */
class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('customer')->check()) {
            return redirect('/account/login?next='.urlencode($request->getRequestUri()));
        }

        return $next($request);
    }
}
