<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppsController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\AbandonedCartController;
use App\Http\Controllers\NavigationController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\CaddyAskController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\ImportExportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OnlineStoreController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageReviewController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Settings\DomainController;
use App\Http\Controllers\Settings\PaymentSettingsController;
use App\Http\Controllers\Settings\ShippingRateController;
use App\Http\Controllers\Settings\StoreSettingsController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CustomerAuthController;
use App\Http\Controllers\Settings\LocaleSettingsController;
use App\Http\Controllers\Storefront\DeliveryCheckController;
use App\Http\Controllers\Storefront\LocaleController;
use App\Http\Controllers\Storefront\NewsletterController;
use App\Http\Controllers\Storefront\OrderStatusController;
use App\Http\Controllers\Storefront\PaymentReturnController;
use App\Http\Controllers\Storefront\SeoController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\ThemeAssetController;
use App\Http\Controllers\ThemeCssController;
use App\Support\Hosts;
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;

// Storefronts: any host that is not the admin app host. Registered first so
// merchant domains reach these routes before the admin routes below.
Route::domain('{storeHost}')
    ->where(['storeHost' => Hosts::storeHostPattern()])
    ->middleware('storefront')
    ->name('storefront.')
    ->group(function () {
        Route::get('/', [StorefrontController::class, 'home'])->name('home');
        Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
        Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
        Route::get('pages/{slug}', [StorefrontController::class, 'page'])->where('slug', '[a-z0-9-]+')->name('page');

        Route::get('products/{slug}', [CatalogController::class, 'product'])->where('slug', '[a-z0-9-]+')->name('product');
        Route::get('categories/{slug}', [CatalogController::class, 'category'])->where('slug', '[a-z0-9-]+')->name('category');
        Route::get('search', [CatalogController::class, 'search'])->name('search');

        Route::post('newsletter', NewsletterController::class)->middleware('throttle:6,1')->name('newsletter');
        Route::get('delivery-check', DeliveryCheckController::class)->middleware('throttle:30,1')->name('delivery-check');
        Route::post('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale');

        Route::get('cart', [CartController::class, 'show'])->name('cart');
        Route::post('cart/add', [CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
        Route::post('cart/update', [CartController::class, 'update'])->middleware('throttle:60,1')->name('cart.update');
        Route::post('cart/remove', [CartController::class, 'remove'])->middleware('throttle:60,1')->name('cart.remove');
        Route::post('cart/discount', [CartController::class, 'discount'])->middleware('throttle:20,1')->name('cart.discount');

        Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('checkout', [CheckoutController::class, 'place'])->middleware('throttle:10,1')->name('checkout.place');
        Route::post('checkout/contact', [CheckoutController::class, 'contact'])->middleware('throttle:30,1')->name('checkout.contact');
        Route::get('cart/recover/{token}', [CartController::class, 'recover'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('cart.recover');
        // Shopper accounts
        Route::get('account/login', [CustomerAuthController::class, 'show'])->name('account.login');
        Route::post('account/login', [CustomerAuthController::class, 'login'])->middleware('throttle:20,1')->name('account.login.attempt');
        Route::get('account/register', [CustomerAuthController::class, 'showRegister'])->name('account.register');
        Route::post('account/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1')->name('account.register.store');
        Route::get('account/forgot-password', [CustomerAuthController::class, 'showForgot'])->name('account.forgot');
        Route::post('account/forgot-password', [CustomerAuthController::class, 'sendReset'])->middleware('throttle:10,1')->name('account.forgot.send');
        Route::get('account/reset/{id}/{hash}', [CustomerAuthController::class, 'showReset'])->where(['id' => '[0-9]+', 'hash' => '[a-f0-9]{40}'])->name('account.reset');
        Route::post('account/reset/{id}/{hash}', [CustomerAuthController::class, 'reset'])->where(['id' => '[0-9]+', 'hash' => '[a-f0-9]{40}'])->middleware('throttle:10,1')->name('account.reset.store');
        Route::post('account/logout', [CustomerAuthController::class, 'logout'])->name('account.logout');
        Route::get('account/verify/{id}/{hash}', [AccountController::class, 'verify'])->where(['id' => '[0-9]+', 'hash' => '[a-f0-9]{40}'])->middleware(['signed', 'throttle:20,1'])->name('account.verify');

        Route::middleware('customer.auth')->group(function () {
            Route::get('account', [AccountController::class, 'overview'])->name('account');
            Route::get('account/orders', [AccountController::class, 'orders'])->name('account.orders');
            Route::get('account/orders/{number}', [AccountController::class, 'order'])->where('number', '[0-9]+')->name('account.order');
            Route::get('account/profile', [AccountController::class, 'profile'])->name('account.profile');
            Route::put('account/profile', [AccountController::class, 'updateProfile'])->middleware('throttle:20,1')->name('account.profile.update');
            Route::put('account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:10,1')->name('account.password');
            Route::get('account/addresses', [AccountController::class, 'addressesPage'])->name('account.addresses');
            Route::post('account/addresses', [AccountController::class, 'storeAddress'])->middleware('throttle:20,1')->name('account.addresses.store');
            Route::put('account/addresses/{id}', [AccountController::class, 'updateAddress'])->where('id', '[0-9]+')->middleware('throttle:20,1')->name('account.addresses.update');
            Route::delete('account/addresses/{id}', [AccountController::class, 'destroyAddress'])->where('id', '[0-9]+')->middleware('throttle:20,1')->name('account.addresses.destroy');
            Route::post('account/verify/resend', [AccountController::class, 'resendVerification'])->middleware('throttle:3,1')->name('account.verify.resend');
        });

        Route::get('orders/{token}', OrderStatusController::class)->where('token', '[A-Za-z0-9]{20,40}')->name('order');
        Route::get('payments/return/{token}', PaymentReturnController::class)->where('token', '[A-Za-z0-9]{20,40}')->middleware('throttle:30,1')->name('payments.return');
    });

// Razorpay tells us about plan payments here (signature-checked, no CSRF token).
Route::post('internal/billing/razorpay', [BillingController::class, 'webhook'])->middleware('throttle:120,1')->name('internal.billing.webhook');

// Payment providers call this when a payment finishes (CSRF-exempt, see bootstrap/app.php). The gateway checks the signature.
Route::post('internal/payments/{gateway}/{slug}', PaymentWebhookController::class)
    ->where(['gateway' => '[a-z0-9_]+', 'slug' => '[a-z0-9-]+'])->middleware('throttle:120,1')->name('internal.payments.webhook');

// A theme written in HTML brings one stylesheet; stores and the editor load it from here (cleaned and fenced when built).
Route::get('theme-css/{publisher}/{name}/{version}.css', ThemeCssController::class)
    ->where(['publisher' => '[a-z0-9-]+', 'name' => '[a-z0-9-]+', 'version' => '[0-9]+\.[0-9]+\.[0-9]+'])->middleware('throttle:240,1')->name('internal.theme-css');

// Fonts of a theme written in HTML, from our own address so browsers accept them on any store domain.
Route::get('theme-assets/{publisher}/{name}/{version}/{path}', ThemeAssetController::class)
    ->where(['publisher' => '[a-z0-9-]+', 'name' => '[a-z0-9-]+', 'version' => '[0-9]+\.[0-9]+\.[0-9]+', 'path' => '[A-Za-z0-9][A-Za-z0-9._/-]{0,120}\.(?:woff2?|ttf|otf)'])
    ->middleware('throttle:600,1')->name('internal.theme-asset');

// Caddy asks this before issuing a certificate for a custom domain.
Route::get('internal/caddy/ask', CaddyAskController::class)->middleware('throttle:120,1')->name('internal.caddy.ask');

Route::get('/', function () {
    return Inertia::render('welcome', [
        // The same prices the Billing screen charges, so the home page can never disagree with them.
        'plans' => collect(\App\Billing\Billing::plans())->map(fn ($p, $key) => ['key' => $key] + collect($p)->only(['name', 'blurb', 'popular', 'features', 'limits', 'monthly', 'yearly'])->all())->values(),
        'trialDays' => (int) config('storefolks.billing.trial_days'),
        'yearlyMonths' => (int) config('storefolks.billing.yearly_months'),
        'gst' => (int) config('storefolks.billing.gst_percent'),
        // Live demo stores (storefolks:demo-stores), so the template cards can link to them.
        'demos' => collect(['aurora', 'bloom', 'voltage', 'heirloom'])->mapWithKeys(fn ($slug) => [$slug => \App\Packages\ThemeCards::demoUrl($slug)])->filter()->all(),
    ]);
})->name('home');

Route::get('docs', fn () => Inertia::render('docs'))->name('docs');

// The platform's own site: the landing page may be indexed, the merchant dashboard never.
Route::get('robots.txt', [SeoController::class, 'platformRobots'])->name('robots');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

// Developer portal: any signed-in account can ask to publish; the platform team approves.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('developers', [DeveloperController::class, 'index'])->name('developers.index');
    Route::get('developers/docs', [DeveloperController::class, 'docs'])->name('developers.docs');
    Route::post('developers/request', [DeveloperController::class, 'requestAccess'])->middleware('throttle:5,1')->name('developers.request');
    Route::post('developers/submit', [DeveloperController::class, 'submit'])->middleware('throttle:20,1')->name('developers.submit');
    Route::delete('developers/packages/{package}', [DeveloperController::class, 'destroy'])->name('developers.destroy');
    Route::delete('developers/versions/{version}', [DeveloperController::class, 'withdraw'])->name('developers.withdraw');

    Route::middleware('platform.admin')->prefix('platform')->group(function () {
        Route::get('/', [PlatformController::class, 'index'])->name('platform.index');
        Route::patch('stores/{store}', [PlatformController::class, 'storeStatus'])->name('platform.stores.status');
        Route::patch('merchants/{user}', [PlatformController::class, 'merchantStatus'])->name('platform.merchants.status');
        Route::get('packages', [PackageReviewController::class, 'index'])->name('platform.packages.index');
        Route::post('packages/versions/{version}/approve', [PackageReviewController::class, 'approve'])->name('platform.packages.approve');
        Route::post('packages/versions/{version}/reject', [PackageReviewController::class, 'reject'])->name('platform.packages.reject');
        Route::patch('packages/publishers/{publisher}', [PackageReviewController::class, 'publisher'])->name('platform.packages.publisher');
    });
});

Route::middleware(['auth', 'verified', 'store.onboarded'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Catalog
    Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
    Route::resource('products', ProductController::class)->except('show');
    Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
    Route::patch('products/{product}/images/{image}', [ProductImageController::class, 'update'])->name('products.images.update');
    Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::patch('inventory/{variant}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::get('inventory/{variant}/history', [InventoryController::class, 'history'])->name('inventory.history');

    // Sales
    Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::resource('orders', OrderController::class)->only(['index', 'store', 'show']);
    Route::post('orders/{order}/paid', [OrderActionController::class, 'markPaid'])->name('orders.paid');
    Route::post('orders/{order}/fulfill', [OrderActionController::class, 'fulfill'])->name('orders.fulfill');
    Route::post('orders/{order}/cancel', [OrderActionController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/refund', [OrderActionController::class, 'refund'])->name('orders.refund');
    Route::post('orders/{order}/note', [OrderActionController::class, 'note'])->name('orders.note');
    Route::get('orders/{order}/invoice', [OrderActionController::class, 'invoice'])->name('orders.invoice');

    Route::get('abandoned-checkouts', [AbandonedCartController::class, 'index'])->name('abandoned.index');
    Route::get('subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
    Route::delete('subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
    Route::resource('customers', CustomerController::class);
    Route::resource('discounts', DiscountController::class)->except('show');
    Route::get('analytics', AnalyticsController::class)->name('analytics');

    // Admin lookups
    Route::get('search/variants', [SearchController::class, 'variants'])->name('search.variants');
    Route::get('search/customers', [SearchController::class, 'customers'])->name('search.customers');

    // Import and export
    Route::get('settings/import-export', [ImportExportController::class, 'index'])->name('settings.import-export');
    Route::get('export/{type}', [ImportExportController::class, 'export'])->name('export.download');
    Route::post('import/{type}', [ImportExportController::class, 'import'])->name('import.store');
    Route::get('import/{type}/sample', [ImportExportController::class, 'sample'])->name('import.sample');

    // Online store: pages and the editor
    Route::get('apps', [AppsController::class, 'index'])->name('apps.index');
    Route::post('apps/{app}/toggle', [AppsController::class, 'toggle'])->where('app', '[a-z0-9-]+')->name('apps.toggle');
    Route::post('store/blocks/{publisher}/{slug}', [AppsController::class, 'installBlock'])->where(['publisher' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])->name('store.blocks.install');
    Route::delete('store/blocks/{publisher}/{slug}', [AppsController::class, 'removeBlock'])->where(['publisher' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])->name('store.blocks.remove');
    Route::put('apps/{app}/settings', [AppsController::class, 'settings'])->where('app', '[a-z0-9-]+')->name('apps.settings');
    Route::get('online-store', [OnlineStoreController::class, 'index'])->name('online-store.index');
    Route::post('online-store/theme', [OnlineStoreController::class, 'applyTheme'])->name('online-store.theme');
    Route::post('online-store/sample-data', [OnlineStoreController::class, 'installSample'])->name('online-store.sample.install');
    Route::delete('online-store/sample-data', [OnlineStoreController::class, 'removeSample'])->name('online-store.sample.remove');
    Route::post('online-store/pages', [OnlineStoreController::class, 'createPage'])->name('online-store.pages.store');
    Route::delete('online-store/pages/{page}', [OnlineStoreController::class, 'destroyPage'])->name('online-store.pages.destroy');
    Route::get('online-store/navigation', [NavigationController::class, 'show'])->name('online-store.navigation');
    Route::put('online-store/navigation', [NavigationController::class, 'update'])->name('online-store.navigation.update');
    Route::get('online-store/navigation/targets', [NavigationController::class, 'targets'])->middleware('throttle:120,1')->name('online-store.navigation.targets');
    Route::get('online-store/pages/{page}/editor', [OnlineStoreController::class, 'editor'])->name('online-store.editor');
    Route::put('online-store/pages/{page}/draft', [OnlineStoreController::class, 'saveDraft'])->name('online-store.draft');
    Route::post('online-store/pages/{page}/publish', [OnlineStoreController::class, 'publish'])->name('online-store.publish');
    Route::get('online-store/pages/{page}/versions', [OnlineStoreController::class, 'versions'])->name('online-store.versions');
    Route::post('online-store/pages/{page}/versions/{version}/restore', [OnlineStoreController::class, 'restore'])->name('online-store.restore');
    Route::get('online-store/media', [OnlineStoreController::class, 'media'])->name('online-store.media');
    Route::post('online-store/media', [OnlineStoreController::class, 'upload'])->middleware('throttle:60,1')->name('online-store.media.store');
    Route::post('online-store/preview-section', [OnlineStoreController::class, 'previewSection'])->name('online-store.preview-section');
    Route::post('online-store/preview-products', [OnlineStoreController::class, 'previewProducts'])->name('online-store.preview-products');

    // Domains
    Route::get('settings/domains', [DomainController::class, 'index'])->name('settings.domains.index');
    Route::post('settings/domains', [DomainController::class, 'store'])->name('settings.domains.store');
    Route::post('settings/domains/{domain}/verify', [DomainController::class, 'verify'])->name('settings.domains.verify');
    Route::post('settings/domains/{domain}/primary', [DomainController::class, 'primary'])->name('settings.domains.primary');
    Route::delete('settings/domains/{domain}', [DomainController::class, 'destroy'])->name('settings.domains.destroy');

    // Store settings
    Route::get('settings/locale', [LocaleSettingsController::class, 'edit'])->name('settings.locale.edit');
    Route::put('settings/locale', [LocaleSettingsController::class, 'update'])->name('settings.locale.update');
    Route::get('settings/store', [StoreSettingsController::class, 'edit'])->name('settings.store.edit');
    Route::patch('settings/store', [StoreSettingsController::class, 'update'])->name('settings.store.update');
    Route::get('settings/billing', [BillingController::class, 'show'])->name('settings.billing');
    Route::post('settings/billing/subscribe', [BillingController::class, 'subscribe'])->middleware('throttle:6,1')->name('settings.billing.subscribe');
    Route::post('settings/billing/cancel', [BillingController::class, 'cancel'])->middleware('throttle:6,1')->name('settings.billing.cancel');
    Route::post('settings/billing/refresh', [BillingController::class, 'refresh'])->middleware('throttle:20,1')->name('settings.billing.refresh');
    Route::get('settings/payments', [PaymentSettingsController::class, 'edit'])->name('settings.payments.edit');
    Route::patch('settings/payments', [PaymentSettingsController::class, 'update'])->name('settings.payments.update');
    Route::get('settings/shipping', [ShippingRateController::class, 'index'])->name('settings.shipping.index');
    Route::post('settings/shipping', [ShippingRateController::class, 'store'])->name('settings.shipping.store');
    Route::patch('settings/shipping/{rate}', [ShippingRateController::class, 'update'])->name('settings.shipping.update');
    Route::delete('settings/shipping/{rate}', [ShippingRateController::class, 'destroy'])->name('settings.shipping.destroy');
});

require __DIR__.'/settings.php';
