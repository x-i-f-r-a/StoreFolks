<?php

namespace App\Services;

use App\Models\Discount;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Payments\PaymentContext;
use App\Payments\PaymentRegistry;

/**
 * The single place where an order total is worked out (paise). The cart and
 * checkout preview and the order that gets saved both call this, so the
 * customer is always charged exactly what they were shown.
 */
class OrderPricing
{
    public function __construct(private DiscountService $discounts) {}

    /**
     * @param  array<int, array{variant: ProductVariant, qty: int}>  $lines
     * @param  array<string, mixed>|null  $address  Needs a "state" to decide CGST/SGST vs IGST.
     * @return array{
     *   lines: array<int, array{variant: ProductVariant, qty: int, gross: int, discount: int, tax_rate: int, tax: int, total: int}>,
     *   subtotal: int, discount_total: int, shipping_total: int, shipping_method: string|null,
     *   cod_fee: int, tax_total: int, total: int, is_interstate: bool, prices_include_tax: bool
     * }
     */
    public function calculate(
        Store $store,
        array $lines,
        ?Discount $discount = null,
        int $shipping = 0,
        ?string $shippingMethod = null,
        string $paymentMethod = 'cod',
        ?array $address = null,
    ): array {
        $subtotal = array_sum(array_map(fn ($l) => $l['variant']->price * $l['qty'], $lines));
        $discountTotal = $discount ? $this->discounts->amountFor($discount, $subtotal) : 0;

        if ($discount?->type === 'free_shipping') {
            $shipping = 0;
            $shippingMethod = 'Free shipping';
        }

        $includeTax = (bool) $store->setting('prices_include_tax');
        $interstate = $address && filled($address['state'] ?? null) && filled($store->state)
            && strcasecmp($address['state'], $store->state) !== 0;

        $remaining = $discountTotal;
        $last = count($lines) - 1;
        $taxTotal = 0;
        $lineTotals = 0;
        $priced = [];

        foreach (array_values($lines) as $i => $line) {
            $gross = $line['variant']->price * $line['qty'];
            $lineDiscount = $subtotal > 0
                ? ($i === $last ? $remaining : (int) round($discountTotal * $gross / $subtotal))
                : 0;
            $remaining -= $lineDiscount;

            $afterDiscount = $gross - $lineDiscount;
            $rate = (int) $line['variant']->product->gst_rate;
            $tax = TaxCalculator::taxOn($afterDiscount, $rate, $includeTax);
            $total = $includeTax ? $afterDiscount : $afterDiscount + $tax;

            $taxTotal += $tax;
            $lineTotals += $total;
            $priced[] = $line + ['gross' => $gross, 'discount' => $lineDiscount, 'tax_rate' => $rate, 'tax' => $tax, 'total' => $total];
        }

        // A method paid in person may add a fee (set by the app that provides it); online methods and unknown ones add none.
        $codFee = app(PaymentRegistry::class)->fee($paymentMethod, $store, new PaymentContext($subtotal - $discountTotal, $address['state'] ?? null, $address['pincode'] ?? null, $address['phone'] ?? null, null, array_values(array_filter(array_map(fn ($l) => $l['variant']->product_id ?? null, $lines)))));

        return [
            'lines' => $priced,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'shipping_total' => $shipping,
            'shipping_method' => $shippingMethod,
            'cod_fee' => $codFee,
            'tax_total' => $taxTotal,
            'total' => $lineTotals + $shipping + $codFee,
            'is_interstate' => $interstate,
            'prices_include_tax' => $includeTax,
        ];
    }

    /**
     * Rates a customer can pick for this order value (cheapest first).
     *
     * @return array<int, ShippingRate>
     */
    public function ratesFor(int $subtotalAfterDiscount): array
    {
        return ShippingRate::query()->where('is_active', true)->orderBy('price')->get()
            ->filter(fn (ShippingRate $r) => $r->appliesTo($subtotalAfterDiscount))
            ->values()
            ->all();
    }
}
