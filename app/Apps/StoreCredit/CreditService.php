<?php

namespace App\Apps\StoreCredit;

use App\Apps\StoreCredit\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OneTimeDiscounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Store credit in paise. The ledger (credit_entries) is the only record; spending turns credit into a single-use discount code. */
class CreditService
{
    /** Hours a code made from spent credit stays usable; an unused one gives the credit back. */
    public const CODE_HOURS = 2;

    public function useAtCart(Store $store): bool
    {
        return (bool) app(AppInstaller::class)->setting($store, 'store-credit', 'use_at_cart', true);
    }

    public function balance(Customer $customer): int
    {
        return (int) CreditEntry::query()->where('customer_id', $customer->id)->sum('amount');
    }

    /** Add (positive) or take away (negative) credit. */
    public function adjust(Customer $customer, int $paise, string $reason = 'adjust', ?string $note = null, ?Order $order = null): CreditEntry
    {
        return CreditEntry::query()->create(['customer_id' => $customer->id, 'amount' => $paise, 'reason' => $reason, 'order_id' => $order?->id, 'note' => $note]);
    }

    /**
     * Spend as much credit as this cart can use. Returns the single-use code that takes that much off.
     *
     * @throws ValidationException
     */
    public function redeemFor(Customer $customer, int $payablePaise): Discount
    {
        return DB::transaction(function () use ($customer, $payablePaise) {
            $amount = min(max(0, $this->balance($customer)), $payablePaise);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['discount_code' => 'You have no store credit to use on this order.']);
            }

            $code = app(OneTimeDiscounts::class)->issue($customer, $amount, 'CR', self::CODE_HOURS);
            CreditEntry::query()->create(['customer_id' => $customer->id, 'amount' => -$amount, 'reason' => 'redeem', 'code' => $code->code, 'note' => 'Used on code '.$code->code]);

            return $code;
        });
    }

    /** Give back the credit behind a code that was never used (it ran out, or its order was cancelled). */
    public function release(CreditEntry $spent): bool
    {
        if (CreditEntry::query()->where('customer_id', $spent->customer_id)->where('reason', 'release')->where('code', $spent->code)->exists()) {
            return false;
        }

        // Cancelling an order frees its code again; with the value back in the balance the code must not be usable a second time.
        Discount::query()->where('code', $spent->code)->update(['is_active' => false]);

        CreditEntry::query()->create(['customer_id' => $spent->customer_id, 'amount' => -$spent->amount, 'reason' => 'release', 'code' => $spent->code, 'note' => 'Code '.$spent->code.' was not used']);

        return true;
    }

    /** Codes that ran out unused: their credit goes back. Run for the store that is current. */
    public function releaseUnused(): int
    {
        $released = 0;

        foreach (CreditEntry::query()->where('reason', 'redeem')->whereNotNull('code')->get() as $spent) {
            $discount = Discount::query()->where('code', $spent->code)->first();

            if ($discount && $discount->used_count === 0 && $discount->ends_at?->isPast()) {
                $released += $this->release($spent) ? 1 : 0;
            }
        }

        return $released;
    }

    public function releaseForCancelled(Order $order): void
    {
        if ($order->discount_code && ($spent = CreditEntry::query()->where('reason', 'redeem')->where('code', $order->discount_code)->first())) {
            $this->release($spent);
        }
    }
}
