<?php

namespace App\Providers;

use App\Domains\CaddyProvisioner;
use App\Domains\DomainProvisioner;
use App\Platform\Apps\AppGate;
use App\Platform\Apps\AppRegistry;
use App\Platform\Apps\Extensions;
use App\Support\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrentStore::class);
        $this->app->singleton(AppGate::class);
        $this->app->singleton(Extensions::class);
        $this->app->singleton(AppRegistry::class);
        $this->app->singleton(\App\Payments\PaymentRegistry::class);
        $this->app->singleton(\App\Shipping\ShippingRegistry::class);
        $this->app->bind(DomainProvisioner::class, CaddyProvisioner::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Apps plug themselves into events through their own entry class (see app/Apps/*/app.json).
        $this->app->make(AppRegistry::class)->boot();

        // $redirect->toast('Saved.') flashes a toast the frontend shows via useFlashToast.
        RedirectResponse::macro('toast', function (string $message, string $type = 'success'): RedirectResponse {
            Inertia::flash('toast', ['type' => $type, 'message' => $message]);

            /** @var RedirectResponse $this */
            return $this;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
