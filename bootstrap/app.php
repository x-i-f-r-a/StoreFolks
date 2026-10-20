<?php

use App\Http\Middleware\EnsureAccountEnabled;
use App\Http\Middleware\EnsureAppOn;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureStoreOnboarded;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveStoreFromHost;
use App\Http\Middleware\RestrictAdminToAppHost;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // _fbp and _fbc are set by the browser (Meta Pixel), so they cannot be encrypted by us.
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', '_fbp', '_fbc']);

        // Payment providers cannot send a CSRF token; their webhooks are checked by signature instead.
        $middleware->preventRequestForgery(except: ['internal/payments/*', 'internal/pay/webhook', 'internal/billing/razorpay']);

        // Resolve the store before route-model binding so bindings are tenant-scoped.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureStoreOnboarded::class);

        // Reject app routes on merchant domains before auth can redirect to the login page.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, RestrictAdminToAppHost::class);

        $middleware->alias([
            'store.onboarded' => EnsureStoreOnboarded::class,
            'storefront' => ResolveStoreFromHost::class,
            'customer.auth' => EnsureCustomer::class,
            'app.on' => EnsureAppOn::class,
            'platform.admin' => EnsurePlatformAdmin::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            EnsureAccountEnabled::class,
            RestrictAdminToAppHost::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
