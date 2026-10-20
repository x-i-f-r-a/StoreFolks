<?php

namespace App\Apps\Wishlist;

use App\Apps\Wishlist\Http\WishlistController;
use App\Apps\Wishlist\Http\WishlistReportController;
use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Platform\Apps\AppInstaller;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Route;

/** Wishlist: a heart on products, a saved-products page, and a report of what is saved most. Plugs in through the platform's seams only. */
class WishlistApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        // Every page learns which products are saved, so each heart can show filled or empty.
        $app->share(function (int $storeId) {
            $store = Store::query()->find($storeId);

            return ['ids' => app(WishlistService::class)->ids(), 'headerIcon' => $store && (bool) app(AppInstaller::class)->setting($store, 'wishlist', 'header_icon', true)];
        });

        $app->accountLink(fn () => ['label' => 'Wishlist', 'href' => '/wishlist']);

        $app->admin(function () {
            Route::get('wishlist-report', WishlistReportController::class)->name('wishlist.report');
        });

        $app->storefront(function () {
            Route::get('wishlist', [WishlistController::class, 'show'])->name('wishlist.show');
            Route::post('wishlist/toggle', [WishlistController::class, 'toggle'])->middleware('throttle:60,1')->name('wishlist.toggle');
        });
    }
}
