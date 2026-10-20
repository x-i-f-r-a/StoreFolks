<?php

namespace App\Http\Middleware;

use App\Domains\StoreResolver;
use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront routes: find the store that owns the request host, scope all
 * queries to it, and send visitors to the store's primary domain.
 */
class ResolveStoreFromHost
{
    public function __construct(private StoreResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        // The host is only a routing parameter, controllers do not need it.
        $request->route()?->forgetParameter('storeHost');

        $store = $this->resolver->forHost($request->getHost());

        abort_if($store === null, 404);

        $canonical = $this->resolver->canonicalHost($store);

        if ($request->isMethod('GET') && strcasecmp($canonical, $request->getHost()) !== 0) {
            return redirect()->away($request->getScheme().'://'.$canonical.$request->getRequestUri(), 301);
        }

        // A demo store (one per theme, see storefolks:demo-stores) lets visitors look and fill a cart, and nothing more.
        if ($store->setting('demo_store') && ! $request->isMethodSafe() && ! $this->allowedInDemo($request)) {
            $message = 'This is a demo store, so nothing is saved here. Create your own store to start selling.';

            return $request->expectsJson() ? response()->json(['message' => $message], 403) : back()->with('success', $message)->withErrors(['cart' => $message]);
        }

        app(CurrentStore::class)->set($store);
        $request->attributes->set('storefront.store', $store);
        Inertia::setRootView('storefront');

        return $next($request);
    }

    /** What a visitor of a demo store may still do: fill the cart, switch language or currency, and save to a wishlist. */
    private function allowedInDemo(Request $request): bool
    {
        return $request->is('cart/*', 'locale', 'wishlist/toggle');
    }
}
