<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

class DiscountService
{
    /**
     * Find a usable discount for a code or fail with a customer-friendly message.
     *
     * @throws ValidationException
     */
    public function resolve(string $code, int $subtotal, ?Customer $customer = null): Discount
    {
        $discount = Discount::query()->where('code', strtoupper(trim($code)))->first();

        if (! $discount || ! $discount->isCurrentlyValid()) {
            throw ValidationException::withMessages(['discount_code' => 'This discount code is not valid.']);
        }

        if ($discount->min_subtotal && $subtotal < $discount->min_subtotal) {
            throw ValidationException::withMessages([
                'discount_code' => 'Spend at least ₹'.number_format($discount->min_subtotal / 100, 2).' to use this code.',
            ]);
        }

        if ($discount->once_per_customer && $customer
            && Order::query()->where('customer_id', $customer->id)->where('discount_code', $discount->code)->where('status', '!=', 'cancelled')->exists()) {
            throw ValidationException::withMessages(['discount_code' => 'This code has already been used by this customer.']);
        }

        return $discount;
    }

    /**
     * Amount (in paise) the discount takes off the goods subtotal.
     */
    public function amountFor(Discount $discount, int $subtotal): int
    {
        return match ($discount->type) {
            'percentage' => (int) round($subtotal * min($discount->value, 100) / 100),
            'fixed' => min($discount->value, $subtotal),
            default => 0,
        };
    }
}
