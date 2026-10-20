<?php

namespace App\Apps\Rewards;

use App\Apps\Rewards\Models\RewardEntry;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OneTimeDiscounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Coins: how many a shopper earns, what they hold, and turning them into money off. The ledger (reward_entries) is the only record. */
class RewardService
{
    /** Hours a code made from spent coins stays usable; unused ones give the coins back. */
    public const CODE_HOURS = 48;

    private function setting(Store $store, string $key, mixed $default): mixed
    {
        return app(AppInstaller::class)->setting($store, 'rewards', $key, $default);
    }

    public function perHundred(Store $store): int
    {
        return max(0, min(100, (int) $this->setting($store, 'earn_per_100', 2)));
    }

    public function signupBonus(Store $store): int
    {
        return max(0, min(100000, (int) $this->setting($store, 'signup_bonus', 100)));
    }

    public function coinsPerRupee(Store $store): int
    {
        return max(1, min(100, (int) $this->setting($store, 'coins_per_rupee', 1)));
    }

    public function minRedeem(Store $store): int
    {
        return max(1, min(1000000, (int) $this->setting($store, 'min_redeem', 100)));
    }

    public function pill(Store $store): bool
    {
        return (bool) $this->setting($store, 'pill', true);
    }

    public function balance(Customer $customer): int
    {
        return (int) RewardEntry::query()->where('customer_id', $customer->id)->sum('points');
    }

    /** Coins a purchase of this many paise (after discounts) earns. */
    public function coinsFor(Store $store, int $paise): int
    {
        return intdiv(max(0, $paise) * $this->perHundred($store), 10000);
    }

    /** What a number of coins is worth, in paise. */
    public function worth(Store $store, int $coins): int
    {
        return intdiv($coins * 100, $this->coinsPerRupee($store));
    }

    public function award(Order $order): void
    {
        $coins = $this->coinsFor($order->store, $order->subtotal - $order->discount_total);

        if (! $order->customer_id || $coins <= 0) {
            return;
        }

        DB::transaction(function () use ($order, $coins) {
            if (! RewardEntry::query()->where('order_id', $order->id)->where('reason', 'order')->exists()) {
                RewardEntry::query()->create(['customer_id' => $order->customer_id, 'points' => $coins, 'reason' => 'order', 'order_id' => $order->id, 'note' => 'Order #'.$order->number]);
            }
        });
    }

    /** Take back coins for money that went back: all of them for a cancelled order, a share for a part refund. Never gives coins back. */
    public function reverse(Order $order): void
    {
        $earned = (int) RewardEntry::query()->where('order_id', $order->id)->where('reason', 'order')->sum('points');

        if ($earned <= 0) {
            return;
        }

        $share = $order->status === 'cancelled' ? 1.0 : min(1.0, $order->refunded_total / max(1, $order->total));
        $keep = (int) floor($earned * (1 - $share));
        $net = (int) RewardEntry::query()->where('order_id', $order->id)->whereIn('reason', ['order', 'reversal'])->sum('points');

        if ($keep < $net) {
            RewardEntry::query()->create(['customer_id' => $order->customer_id, 'points' => $keep - $net, 'reason' => 'reversal', 'order_id' => $order->id, 'note' => 'Order #'.$order->number.($share >= 1 ? ' cancelled' : ' refunded')]);
        }
    }

    public function signup(Customer $customer): void
    {
        $bonus = $this->signupBonus($customer->store);

        if ($bonus > 0 && ! RewardEntry::query()->where('customer_id', $customer->id)->where('reason', 'signup')->exists()) {
            RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => $bonus, 'reason' => 'signup', 'note' => 'Welcome bonus']);
        }
    }

    /**
     * Spend coins on this cart: as many as the cart can use, up to what the shopper holds. Returns the single-use code that takes
     * that much off.
     *
     * @throws ValidationException
     */
    public function redeemFor(Customer $customer, Store $store, int $payablePaise): Discount
    {
        return DB::transaction(function () use ($customer, $store, $payablePaise) {
            $balance = $this->balance($customer);
            $coins = min($balance, intdiv($payablePaise * $this->coinsPerRupee($store), 100));

            if ($coins < $this->minRedeem($store)) {
                throw ValidationException::withMessages(['discount_code' => $balance < $this->minRedeem($store)
                    ? 'You need at least '.$this->minRedeem($store).' coins to spend them.'
                    : 'Add a little more to your cart to spend your coins.']);
            }

            $code = app(OneTimeDiscounts::class)->issue($customer, $this->worth($store, $coins), 'RWD', self::CODE_HOURS);
            RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => -$coins, 'reason' => 'redeem', 'code' => $code->code, 'note' => 'Spent on code '.$code->code]);

            return $code;
        });
    }

    /** Give back the coins behind a code that was never used (it ran out, or its order was cancelled). */
    public function release(RewardEntry $spent): bool
    {
        if (RewardEntry::query()->where('customer_id', $spent->customer_id)->where('reason', 'release')->where('code', $spent->code)->exists()) {
            return false;
        }

        // Cancelling an order frees its code again; with the value back in the balance the code must not be usable a second time.
        Discount::query()->where('code', $spent->code)->update(['is_active' => false]);

        RewardEntry::query()->create(['customer_id' => $spent->customer_id, 'points' => -$spent->points, 'reason' => 'release', 'code' => $spent->code, 'note' => 'Code '.$spent->code.' was not used']);

        return true;
    }

    /** Codes that ran out unused: their coins go back. Run for the store that is current. */
    public function releaseUnused(): int
    {
        $released = 0;

        foreach (RewardEntry::query()->where('reason', 'redeem')->whereNotNull('code')->get() as $spent) {
            $discount = Discount::query()->where('code', $spent->code)->first();

            if ($discount && $discount->used_count === 0 && $discount->ends_at?->isPast()) {
                $released += $this->release($spent) ? 1 : 0;
            }
        }

        return $released;
    }

    public function releaseForCancelled(Order $order): void
    {
        if ($order->discount_code && ($spent = RewardEntry::query()->where('reason', 'redeem')->where('code', $order->discount_code)->first())) {
            $this->release($spent);
        }
    }
}
