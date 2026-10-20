<?php

namespace App\Apps\ShopifyImport;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\Imports\ImportResult;
use App\Services\OrderService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Brings past Shopify orders in as history. They are written straight to the order tables: no stock is taken, no
 * email or tracking event fires, and nothing is charged. Orders get our own next numbers in the order they were placed
 * (the Shopify number is kept in the order's notes and tags), and running the import again skips what is already in.
 */
class OrderImporter
{
    public function __construct(private OrderService $orders) {}

    /** @param array<string, mixed> $o A Shopify order. */
    public function import(Store $store, array $o, string $domain, ImportResult $result): void
    {
        $ref = "shopify:$domain:".($o['id'] ?? '');
        $name = (string) ($o['name'] ?? '#'.($o['order_number'] ?? '?'));

        if (Order::query()->where('import_ref', $ref)->exists()) {
            $result->skipped++;

            return;
        }

        $lines = array_values((array) ($o['line_items'] ?? []));

        if ($lines === []) {
            $result->warn("$name: has no items, skipped.");

            return;
        }

        DB::transaction(function () use ($store, $o, $ref, $name, $lines, $result) {
            $placed = isset($o['created_at']) ? Carbon::parse($o['created_at']) : now();
            $customer = $this->customer($o);
            [$status, $payment, $fulfilment] = $this->states($o);
            $shipping = Mapper::paise($o['total_shipping_price_set']['shop_money']['amount'] ?? collect($o['shipping_lines'] ?? [])->sum('price'));
            $tax = Mapper::paise($o['total_tax'] ?? 0);
            $total = Mapper::paise($o['total_price'] ?? 0);
            $number = (int) (Order::query()->max('number') ?? 1000) + 1;
            $address = $this->address($o['shipping_address'] ?? $o['billing_address'] ?? []);
            $interstate = collect($lines)->flatMap(fn ($l) => $l['tax_lines'] ?? [])->contains(fn ($t) => str_contains(strtoupper((string) ($t['title'] ?? '')), 'IGST'));

            $order = new Order;
            $order->forceFill([
                'store_id' => $store->id,
                'number' => $number,
                'public_token' => \Illuminate\Support\Str::random(32),
                'customer_id' => $customer?->id,
                'email' => $o['email'] ?? $o['contact_email'] ?? null,
                'phone' => $this->phone($o['phone'] ?? ($o['shipping_address']['phone'] ?? null)),
                'status' => $status,
                'payment_status' => $payment,
                'fulfillment_status' => $fulfilment,
                'payment_method' => Mapper::paymentMethod($o),
                'source' => 'shopify_import',
                'currency' => $o['currency'] ?? 'INR',
                'prices_include_tax' => (bool) ($o['taxes_included'] ?? true),
                'is_interstate' => $interstate,
                'subtotal' => Mapper::paise($o['total_line_items_price'] ?? $o['subtotal_price'] ?? 0),
                'discount_total' => Mapper::paise($o['total_discounts'] ?? 0),
                'shipping_total' => $shipping,
                'tax_total' => $tax,
                'cod_fee' => 0,
                'total' => $total,
                'refunded_total' => $payment === 'refunded' ? $total : Mapper::paise(collect($o['refunds'] ?? [])->flatMap(fn ($r) => $r['transactions'] ?? [])->where('kind', 'refund')->sum('amount')),
                'discount_code' => collect($o['discount_codes'] ?? [])->first()['code'] ?? null,
                'shipping_method' => collect($o['shipping_lines'] ?? [])->first()['title'] ?? null,
                'shipping_address' => $address ?: null,
                'billing_address' => $this->address($o['billing_address'] ?? []) ?: $address ?: null,
                'notes' => "Imported from Shopify order $name".(filled($o['note'] ?? null) ? "\n".$o['note'] : ''),
                'tags' => array_values(array_filter(["shopify:$name", ...array_map('trim', explode(',', (string) ($o['tags'] ?? '')))])),
                'import_ref' => $ref,
                'cancel_reason' => $status === 'cancelled' ? ($o['cancel_reason'] ?? null) : null,
                'placed_at' => $placed,
                'paid_at' => $payment === 'pending' ? null : ($placed),
                'cancelled_at' => $status === 'cancelled' && ! empty($o['cancelled_at']) ? Carbon::parse($o['cancelled_at']) : null,
                'created_at' => $placed,
                'updated_at' => $placed,
            ])->save();
            $order->update(['invoice_number' => $store->setting('invoice_prefix').$order->number]);

            foreach ($lines as $l) {
                $qty = max(1, (int) ($l['quantity'] ?? 1));
                $unit = Mapper::paise($l['price'] ?? 0);
                $discount = Mapper::paise(collect($l['discount_allocations'] ?? [])->sum('amount'));
                $lineTax = collect($l['tax_lines'] ?? []);
                $variant = ($l['sku'] ?? '') !== '' ? ProductVariant::query()->where('sku', $l['sku'])->first() : null;

                $order->items()->create([
                    'product_id' => $variant?->product_id,
                    'variant_id' => $variant?->id,
                    'title' => (string) ($l['title'] ?? $l['name'] ?? 'Item'),
                    'variant_title' => ($l['variant_title'] ?? '') !== '' && $l['variant_title'] !== 'Default Title' ? $l['variant_title'] : null,
                    'sku' => ($l['sku'] ?? '') !== '' ? $l['sku'] : null,
                    'quantity' => $qty,
                    'fulfilled_quantity' => $fulfilment === 'fulfilled' ? $qty : max(0, $qty - (int) ($l['fulfillable_quantity'] ?? $qty)),
                    'price' => $unit,
                    'discount' => $discount,
                    'tax_rate' => (int) round(((float) ($lineTax->first()['rate'] ?? 0)) * 100),
                    'tax_amount' => Mapper::paise($lineTax->sum('price')),
                    'total' => $unit * $qty - $discount + (($o['taxes_included'] ?? true) ? 0 : Mapper::paise($lineTax->sum('price'))),
                    'created_at' => $placed,
                    'updated_at' => $placed,
                ]);
            }

            $this->orders->event($order, 'created', "Imported from Shopify order $name.");
            $this->orders->refreshCustomerStats($customer);
            $result->created++;
        });
    }

    /** @return array{0: string, 1: string, 2: string} status, payment status, fulfilment status */
    private function states(array $o): array
    {
        $fulfilment = match ($o['fulfillment_status'] ?? null) {
            'fulfilled' => 'fulfilled',
            'partial' => 'partial',
            default => 'unfulfilled',
        };
        $payment = match ($o['financial_status'] ?? 'pending') {
            'paid' => 'paid',
            'refunded' => 'refunded',
            'partially_refunded' => 'partially_refunded',
            default => 'pending',
        };
        $status = ! empty($o['cancelled_at']) ? 'cancelled' : ($fulfilment === 'fulfilled' && $payment !== 'pending' ? 'closed' : 'open');

        return [$status, $payment, $fulfilment];
    }

    private function customer(array $o): ?Customer
    {
        $email = strtolower((string) ($o['email'] ?? $o['customer']['email'] ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? Customer::query()->where('email', $email)->first() : null;
    }

    /** @return array<string, string> */
    private function address(array $a): array
    {
        if (($a['address1'] ?? '') === '') {
            return [];
        }

        return array_filter([
            'name' => (string) ($a['name'] ?? trim(($a['first_name'] ?? '').' '.($a['last_name'] ?? ''))),
            'phone' => $this->phone($a['phone'] ?? null),
            'line1' => $a['address1'],
            'line2' => $a['address2'] ?? null,
            'city' => $a['city'] ?? '',
            'state' => $a['province'] ?? '',
            'pincode' => preg_replace('/\D/', '', (string) ($a['zip'] ?? '')),
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function phone(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        $digits = strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }
}
