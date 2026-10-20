<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Discount;
use Illuminate\Support\Str;

/**
 * A single-use discount code for a fixed amount, made on the spot when a shopper spends something they hold (reward coins,
 * store credit). The code is secret, short-lived and only ever worth what was taken from their balance.
 */
class OneTimeDiscounts
{
    public function issue(Customer $customer, int $paise, string $prefix, int $hours = 24): Discount
    {
        do {
            $code = $prefix.'-'.Str::upper(Str::random(8));
        } while (Discount::query()->where('code', $code)->exists());

        return Discount::query()->create([
            'code' => $code, 'title' => 'Issued to '.$customer->full_name, 'type' => 'fixed', 'value' => $paise,
            'usage_limit' => 1, 'once_per_customer' => true, 'ends_at' => now()->addHours($hours), 'is_active' => true,
        ]);
    }
}
