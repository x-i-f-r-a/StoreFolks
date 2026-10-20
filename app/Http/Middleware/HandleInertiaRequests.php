<?php

namespace App\Http\Middleware;

use App\Platform\Apps\AppRegistry;
use App\Support\Hosts;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Storefronts get no admin data and no platform identity.
        if (! Hosts::isAppHost($request->getHost())) {
            return [
                ...parent::share($request),
                // One-time messages from account actions ("Profile saved.").
                'flash' => ['success' => fn () => $request->hasSession() ? $request->session()->get('success') : null],
            ];
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'store' => fn () => ($store = $request->attributes->get('store')) ? [
                'id' => $store->id,
                'name' => $store->name,
                'slug' => $store->slug,
                'domain' => $store->domain(),
                'currency' => $store->currency,
            ] : null,
            // Sidebar entries that apps add, for the apps that are on.
            'appNav' => fn () => ($store = $request->attributes->get('store')) ? app(AppRegistry::class)->navFor($store->id) : [],
            // The apps this store has on, for the sidebar's Apps list.
            'installedApps' => fn () => ($store = $request->attributes->get('store')) ? app(AppRegistry::class)->installedFor($store->id) : [],
            // Plan status for the banner: trial days left, or a plan that needs attention. Null until the store has a plan record.
            'billing' => fn () => ($store = $request->attributes->get('store')) ? app(\App\Billing\Billing::class)->summary($store) : null,
            'isPlatformAdmin' => fn () => (bool) $request->user()?->isPlatformAdmin(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
