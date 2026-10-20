<?php

namespace App\Apps\ShopifyImport;

use App\Apps\ShopifyImport\Http\ImportController;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

/** Moves a Shopify store across: products and collections, customers and past orders, through Shopify's Admin API. */
class ShopifyImportApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->admin(function () {
            Route::get('shopify-import', [ImportController::class, 'show'])->name('shopify-import.show');
            Route::get('shopify-import/status', [ImportController::class, 'status'])->middleware('throttle:120,1')->name('shopify-import.status');
            Route::post('shopify-import', [ImportController::class, 'start'])->middleware('throttle:6,1')->name('shopify-import.start');
        });
    }
}
