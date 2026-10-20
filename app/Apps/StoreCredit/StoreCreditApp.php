<?php

namespace App\Apps\StoreCredit;

use App\Apps\StoreCredit\Http\CreditAdminController;
use App\Apps\StoreCredit\Http\CreditStorefrontController;
use App\Events\Orders\OrderCancelled;
use App\Models\Customer;
use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Platform\Apps\AppGate;
use App\Storefront\Locale;
use App\Support\CurrentStore;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;

/**
 * Store credit: the merchant gives a customer credit, the customer sees it in their account and spends it at the cart.
 * Plugs in through the platform's seams only; spending works by making a single-use discount code, so checkout itself is untouched.
 */
class StoreCreditApp implements AppEntry
{
    private const APP = 'store-credit';

    public function register(AppContext $app): void
    {
        // A cancelled order that was paid for with credit gives the credit back.
        $app->listen(OrderCancelled::class, Listeners\CreditListener::class, 'cancelled');

        $app->accountLink(fn () => ['label' => 'Store credit', 'href' => '/credit']);

        $app->cartPerk(function (?Customer $customer, array $quote) {
            $store = Store::query()->findOrFail(app(CurrentStore::class)->id());
            $credit = app(CreditService::class);

            if (! $customer || ! $credit->useAtCart($store) || $quote['discountCode']) {
                return null;
            }

            $balance = max(0, $credit->balance($customer));
            $use = min($balance, max(0, (int) $quote['subtotal'] - (int) $quote['discountTotal']));

            $say = fn (string $text, array $values = []) => app(Locale::class)->t($store, $text, $values);

            return $use > 0 ? [
                'id' => 'store-credit', 'title' => $say('You have {amount} store credit', ['amount' => self::rupees($balance)]),
                'text' => $say('Use {amount} of it on this order.', ['amount' => self::rupees($use)]), 'button' => $say('Use {amount} credit', ['amount' => self::rupees($use)]), 'href' => '/credit/redeem', 'method' => 'post',
            ] : null;
        });

        $app->admin(function () {
            Route::get('store-credit', [CreditAdminController::class, 'index'])->name('credit.index');
            Route::post('store-credit/adjust', [CreditAdminController::class, 'adjust'])->name('credit.adjust');
        });

        $app->storefront(function () {
            Route::get('credit', [CreditStorefrontController::class, 'show'])->name('credit.show');
            Route::post('credit/redeem', [CreditStorefrontController::class, 'redeem'])->middleware('throttle:10,1')->name('credit.redeem');
        });

        // Credit from codes nobody used goes back to its owners.
        $app->schedule(fn (Schedule $s) => $s->call(function () {
            foreach (Store::query()->get() as $store) {
                if (app(AppGate::class)->enabled(self::APP, $store->id)) {
                    app(CurrentStore::class)->set($store);
                    app(CreditService::class)->releaseUnused();
                }
            }
        })->name('store-credit:release-unused')->hourly()->withoutOverlapping());
    }

    private static function rupees(int $paise): string
    {
        return '₹'.number_format($paise / 100, $paise % 100 ? 2 : 0);
    }
}
