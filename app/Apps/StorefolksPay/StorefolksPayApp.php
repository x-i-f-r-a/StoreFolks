<?php

namespace App\Apps\StorefolksPay;

use App\Apps\StorefolksPay\Http\PayAdminController;
use App\Apps\StorefolksPay\Http\PayWebhookController;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

/**
 * Payments for merchants with no payment account of their own, through Cashfree's Embedded Payments partner
 * program: each store becomes its own Cashfree sub-merchant, does its own KYC, and is settled by Cashfree.
 */
class StorefolksPayApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->paymentGateway('storefolks_pay', 'UPI, cards and netbanking', StorefolksPayGateway::class);

        // One address for every store's events; the Partner Dashboard is pointed here. Signature-checked, so no CSRF token.
        Route::post('internal/pay/webhook', PayWebhookController::class)->middleware(['web', 'throttle:300,1'])->name('internal.pay.webhook');

        $app->admin(function () {
            Route::get('pay', [PayAdminController::class, 'show'])->name('pay.show');
            Route::post('pay', [PayAdminController::class, 'create'])->middleware('throttle:6,1')->name('pay.create');
            Route::get('pay/link', [PayAdminController::class, 'link'])->middleware('throttle:20,1')->name('pay.link');
            Route::post('pay/refresh', [PayAdminController::class, 'refresh'])->middleware('throttle:20,1')->name('pay.refresh');
        });
    }
}
