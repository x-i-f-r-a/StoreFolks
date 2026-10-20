<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * An account the platform team turned off is signed out on its very next request, wherever it was signed in (a browser left open,
 * a saved "remember me", a passkey), and sent to the login page with the reason.
 */
class EnsureAccountEnabled
{
    public const MESSAGE = 'This account has been turned off. Please contact support.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->disabled_at !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', self::MESSAGE);
        }

        return $next($request);
    }
}
