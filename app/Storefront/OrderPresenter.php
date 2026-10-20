<?php

namespace App\Storefront;

use App\Models\Order;
use App\Platform\Apps\Extensions;

/** Turns an order into the plain shape the storefront's order pages read. */
class OrderPresenter
{
    /** @return array<string, mixed> */
    public function detail(Order $order): array
    {
        $order->loadMissing(['items', 'fulfillments']);
        $addr = $order->shipping_address ?? [];

        return [
            'number' => $order->number,
            'token' => $order->public_token,
            'placedAt' => $order->placed_at?->toIso8601String(),
            'status' => $order->status,
            'paymentStatus' => $order->payment_status,
            'fulfillmentStatus' => $order->fulfillment_status,
            'paymentMethod' => $order->payment_method,
            'subtotal' => $order->subtotal,
            'discount' => $order->discount_total,
            'shipping' => $order->shipping_total,
            'codFee' => $order->cod_fee,
            'tax' => $order->tax_total,
            'taxIncluded' => $order->prices_include_tax,
            'total' => $order->total,
            'email' => $order->email,
            'address' => $addr ? [
                'name' => $addr['name'] ?? null,
                'lines' => array_values(array_filter([$addr['line1'] ?? null, $addr['line2'] ?? null, trim(($addr['city'] ?? '').', '.($addr['state'] ?? '').' '.($addr['pincode'] ?? ''), ' ,')])),
                'phone' => $addr['phone'] ?? null,
            ] : null,
            'items' => $order->items->map(fn ($i) => [
                'title' => $i->title,
                'variantTitle' => $i->variant_title,
                'image' => $i->image_url,
                'quantity' => $i->quantity,
                'total' => $i->total,
            ])->all(),
            'links' => app(Extensions::class)->orderLinks($order),
            'apps' => (object) app(Extensions::class)->orderContext($order),
            'tracking' => $order->fulfillments->map(fn ($f) => [
                'company' => $f->tracking_company,
                'number' => $f->tracking_number,
                'url' => $f->tracking_url && preg_match('#^https?://#i', $f->tracking_url) ? $f->tracking_url : null,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> A short row for an order list. */
    public function summary(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'number' => $order->number,
            'token' => $order->public_token,
            'placedAt' => $order->placed_at?->toIso8601String(),
            'status' => $order->status,
            'paymentStatus' => $order->payment_status,
            'fulfillmentStatus' => $order->fulfillment_status,
            'total' => $order->total,
            'itemCount' => (int) $order->items->sum('quantity'),
            'images' => $order->items->take(4)->map(fn ($i) => $i->image_url)->all(),
            'titles' => $order->items->take(2)->pluck('title')->all(),
        ];
    }
}
