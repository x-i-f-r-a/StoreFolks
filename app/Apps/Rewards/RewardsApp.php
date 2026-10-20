<?php

namespace App\Apps\Rewards;

use App\Apps\Rewards\Http\RewardAdminController;
use App\Apps\Rewards\Http\RewardStorefrontController;
use App\Apps\Rewards\Listeners\RewardListener;
use App\Events\CustomerRegistered;
use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderPaid;
use App\Events\Orders\OrderRefunded;
use App\Models\Customer;
use App\Models\Store;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Platform\Apps\AppGate;
use App\Storefront\CustomerAccounts;
use App\Storefront\Locale;
use App\Support\CurrentStore;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;

/**
 * Reward coins: shoppers earn coins on paid orders and for signing up, and spend them as money off. Plugs in through the
 * platform's seams only; spending works by making a single-use discount code, so checkout itself is untouched.
 */
class RewardsApp implements AppEntry
{
    private const APP = 'rewards';

    public function register(AppContext $app): void
    {
        $app->listen(OrderPaid::class, RewardListener::class, 'paid');
        $app->listen(OrderRefunded::class, RewardListener::class, 'refunded');
        $app->listen(OrderCancelled::class, RewardListener::class, 'cancelled');
        $app->listen(CustomerRegistered::class, RewardListener::class, 'registered');

        // The product page can say how many coins a purchase earns.
        $app->productContext(function () {
            $store = Store::query()->findOrFail(app(CurrentStore::class)->id());
            $per = app(RewardService::class)->perHundred($store);

            return $per > 0 ? ['rewards' => ['per100' => $per]] : [];
        });

        $app->accountLink(fn () => ['label' => 'Reward coins', 'href' => '/rewards']);
        $app->cartPerk(fn (?Customer $customer, array $quote) => $this->perk($customer, $quote));

        $app->widget(function (int $storeId) {
            $store = Store::query()->find($storeId);

            return $store && app(RewardService::class)->pill($store) && app(CustomerAccounts::class)->mode($store) !== 'off'
                ? ['type' => 'rewards_pill', 'props' => ['href' => '/rewards']]
                : null;
        });

        $app->admin(function () {
            Route::get('rewards', [RewardAdminController::class, 'index'])->name('rewards.index');
            Route::post('rewards/adjust', [RewardAdminController::class, 'adjust'])->name('rewards.adjust');
        });

        $app->storefront(function () {
            Route::get('rewards', [RewardStorefrontController::class, 'show'])->name('rewards.show');
            Route::post('rewards/redeem', [RewardStorefrontController::class, 'redeem'])->middleware('throttle:10,1')->name('rewards.redeem');
        });

        // Coins from codes nobody used go back to their owners.
        $app->schedule(fn (Schedule $s) => $s->call(function () {
            foreach (Store::query()->get() as $store) {
                if (app(AppGate::class)->enabled(self::APP, $store->id)) {
                    app(CurrentStore::class)->set($store);
                    app(RewardService::class)->releaseUnused();
                }
            }
        })->name('rewards:release-unused')->hourly()->withoutOverlapping());
    }

    /**
     * What the cart page offers: log in to earn, spend what you hold, or how far off spending is.
     *
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>|null
     */
    private function perk(?Customer $customer, array $quote): ?array
    {
        $store = Store::query()->findOrFail(app(CurrentStore::class)->id());
        $rewards = app(RewardService::class);
        $say = fn (string $text, array $values = []) => app(Locale::class)->t($store, $text, $values);
        $payable = max(0, (int) $quote['subtotal'] - (int) $quote['discountTotal']);
        $earn = $rewards->coinsFor($store, $payable);

        if (! $customer) {
            return app(CustomerAccounts::class)->mode($store) === 'off' ? null : [
                'id' => 'rewards', 'title' => $say('Earn reward coins'),
                'text' => $earn > 0 ? $say('Log in to earn {n} coins on this order and spend the ones you already have.', ['n' => $earn]) : $say('Log in to earn coins and spend the ones you already have.'),
                'button' => $say('Log in'), 'href' => '/account/login?next=/cart', 'method' => 'get',
            ];
        }

        $balance = max(0, $rewards->balance($customer));
        $usable = min($balance, intdiv($payable * $rewards->coinsPerRupee($store), 100));
        $title = $say('You have {n} coins', ['n' => $balance]);
        $willEarn = $earn > 0 ? $say('You will earn {n} coins on this order.', ['n' => $earn]).' ' : '';

        if ($usable >= $rewards->minRedeem($store) && ! $quote['discountCode']) {
            $paise = $rewards->worth($store, $usable);
            $off = '₹'.number_format($paise / 100, $paise % 100 ? 2 : 0);

            return ['id' => 'rewards', 'title' => $title, 'text' => $willEarn.$say('Spend {n} of them to take {off} off.', ['n' => $usable, 'off' => $off]), 'button' => $say('Use {n} coins', ['n' => $usable]), 'href' => '/rewards/redeem', 'method' => 'post'];
        }

        $why = $quote['discountCode'] ? $say('Coins cannot be combined with another code.') : $say('Spend them once you have {n} or more.', ['n' => $rewards->minRedeem($store)]);

        return $balance > 0 || $earn > 0 ? ['id' => 'rewards', 'title' => $title, 'text' => trim($willEarn.$why), 'button' => null, 'href' => null, 'method' => 'get'] : null;
    }
}
