<?php

namespace App\Apps\CashOnDelivery;

use App\Apps\CashOnDelivery\Http\CodController;
use App\Models\Product;
use App\Models\Store;
use App\Payments\PaymentContext;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Route;

/**
 * Cash on delivery as an app: the checkout option, its fee, and the rules that protect a store from orders that
 * never arrive (order value, area, blocked numbers, repeat orders, products that cannot go cash). On for every store.
 */
class CashOnDeliveryApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->offlinePaymentMethod('cod', 'Cash on delivery', fn (Store $store, PaymentContext $c) => Rules::offer($store, $c));

        // The product page says cash on delivery is possible, unless the store switched it off or excluded this product's category.
        $app->productContext(function (array $product) {
            $rules = Rules::for(Store::query()->findOrFail(app(CurrentStore::class)->id()));
            $excluded = $rules['exclude_categories'] && Product::query()->whereKey($product['id'])->whereHas('categories', fn ($q) => $q->whereIn('categories.id', (array) $rules['exclude_categories']))->exists();

            return $rules['enabled'] && ! $excluded ? ['cod' => true] : [];
        });

        $app->admin(function () {
            Route::get('cod', [CodController::class, 'show'])->name('cod.show');
            Route::put('cod', [CodController::class, 'update'])->name('cod.update');
        });
    }
}
