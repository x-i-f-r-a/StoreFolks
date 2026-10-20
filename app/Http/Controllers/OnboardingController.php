<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOnboardingRequest;
use App\Models\Page;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Support\Str;
use App\Storefront\ThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function __construct(private StorefrontProvisioner $storefront, private ThemeService $themes) {}

    public function show(Request $request): Response|RedirectResponse
    {
        if ($request->user()->currentStore()) {
            return to_route('dashboard');
        }

        $options = config('storefolks.onboarding');

        return Inertia::render('onboarding', [
            'options' => [
                'sellingStages' => $options['selling_stages'],
                'categories' => $options['categories'],
                'revenueBands' => $options['revenue_bands'],
                'states' => config('storefolks.states'),
            ],
            'storeDomain' => config('storefolks.store_domain'),
        ]);
    }

    public function store(StoreOnboardingRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->currentStore()) {
            return to_route('dashboard');
        }

        $store = $user->stores()->make($request->validated());
        $store->onboarded_at = now();
        $store->save();

        $this->storefront->ensure($store);
        $this->themes->applyRecommended($store);

        // A new store starts with a real search listing (a title and a description) instead of a blank one; the merchant can change it in Settings.
        $kind = Str::lower((string) config("storefolks.onboarding.categories.{$store->category}", 'products'));
        Page::query()->where('type', 'home')->update([
            'seo_title' => Str::limit($store->name.' - '.Str::ucfirst($kind).' online', 70, ''),
            'seo_description' => Str::limit("Shop {$kind} online at {$store->name}. Secure checkout, cash on delivery and delivery across India.", 160, ''),
        ]);

        return to_route('dashboard');
    }
}
