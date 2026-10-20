<?php

namespace App\Apps\Offers;

use App\Apps\Offers\Http\OfferAdminController;
use App\Apps\Offers\Models\StoreOffer;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

/** Offers box: offers the merchant writes, shown on product pages. Display only; it never touches a price. */
class OffersApp implements AppEntry
{
    /** Offers shown on one product page. */
    private const MAX = 8;

    public function register(AppContext $app): void
    {
        $app->productContext(function (array $product) {
            $price = min(array_column($product['variants'] ?? [], 'price') ?: [0]);

            $offers = StoreOffer::query()->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('min_amount')->orWhere('min_amount', '<=', $price))
                ->orderBy('position')->orderBy('id')->limit(self::MAX)->get()
                ->map(fn (StoreOffer $o) => ['kind' => $o->kind, 'label' => StoreOffer::KINDS[$o->kind] ?? 'Offer', 'title' => $o->title, 'text' => $o->text, 'terms' => $o->terms, 'code' => $o->code])->all();

            return $offers === [] ? [] : ['offers' => $offers];
        });

        $app->admin(function () {
            Route::get('offers', [OfferAdminController::class, 'index'])->name('offers.index');
            Route::post('offers', [OfferAdminController::class, 'store'])->name('offers.store');
            Route::patch('offers/{offer}', [OfferAdminController::class, 'update'])->name('offers.update');
            Route::delete('offers/{offer}', [OfferAdminController::class, 'destroy'])->name('offers.destroy');
        });
    }
}
