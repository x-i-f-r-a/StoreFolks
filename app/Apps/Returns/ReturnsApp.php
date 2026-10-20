<?php

namespace App\Apps\Returns;

use App\Apps\Returns\Http\ReturnAdminController;
use App\Apps\Returns\Http\ReturnStorefrontController;
use App\Apps\Returns\Models\ReturnRequest;
use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Route;

/**
 * Returns and replacements: the shopper asks from their order page, the merchant approves, receives the items and then
 * refunds the money or sends a replacement. Plugs in through the platform's seams only.
 */
class ReturnsApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        // The product page tells shoppers how long they have to send something back.
        $app->productContext(function () {
            $returns = app(ReturnService::class);
            $store = Store::query()->findOrFail(app(CurrentStore::class)->id());
            $days = $returns->windowDays($store);

            return $days > 0 && $returns->kinds($store) !== [] ? ['returns' => ['days' => $days, 'kinds' => $returns->kinds($store)]] : [];
        });

        // The order page offers the way in while a request is still possible, or shows that one is open.
        $app->orderLink(function (Order $order) {
            $service = app(ReturnService::class);
            $has = ReturnRequest::query()->where('order_id', $order->id)->exists();

            return $service->refusal($order) === null || $has ? ['label' => $has ? 'Your return requests' : 'Return or replace items', 'href' => '/returns/'.$order->public_token] : null;
        });

        $app->admin(function () {
            Route::get('returns', [ReturnAdminController::class, 'index'])->name('returns.index');
            Route::patch('returns/{returnRequest}/decide', [ReturnAdminController::class, 'decide'])->name('returns.decide');
            Route::patch('returns/{returnRequest}/received', [ReturnAdminController::class, 'received'])->name('returns.received');
            Route::patch('returns/{returnRequest}/complete', [ReturnAdminController::class, 'complete'])->name('returns.complete');
        });

        $app->storefront(function () {
            Route::get('returns/{token}', [ReturnStorefrontController::class, 'show'])->where('token', '[A-Za-z0-9]{20,40}')->name('returns.show');
            Route::post('returns/{token}', [ReturnStorefrontController::class, 'submit'])->where('token', '[A-Za-z0-9]{20,40}')->middleware('throttle:10,1')->name('returns.submit');
            Route::post('returns/{token}/{id}/cancel', [ReturnStorefrontController::class, 'cancel'])->where(['token' => '[A-Za-z0-9]{20,40}', 'id' => '[0-9]+'])->middleware('throttle:10,1')->name('returns.cancel');
        });
    }
}
