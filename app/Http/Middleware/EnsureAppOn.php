<?php

namespace App\Http\Middleware;

use App\Platform\Apps\AppGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pages an app adds exist only for stores where that app is on: anywhere else they are simply not found. */
class EnsureAppOn
{
    public function __construct(private AppGate $gate) {}

    public function handle(Request $request, Closure $next, string $app): Response
    {
        abort_unless($this->gate->enabled($app), 404);

        return $next($request);
    }
}
