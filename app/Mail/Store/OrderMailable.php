<?php

namespace App\Mail\Store;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Media;

/** Shared pieces of every order email: the items, the totals, the address and the "view your order" link. */
abstract class OrderMailable extends StoreMailable
{
    public function __construct(public Order $order)
    {
        parent::__construct($order->store);
    }

    /** @return array<string, mixed> */
    protected function orderData(): array
    {
        $order = $this->order->loadMissing('items');
        $address = $order->shipping_address ?? [];

        return [
            'order' => $order,
            'items' => $order->items->map(fn (OrderItem $i) => [
                'title' => $i->title,
                'variant' => $i->variant_title,
                'quantity' => $i->quantity,
                'price' => self::inr($i->price),
                'total' => self::inr($i->total),
                'image' => $i->image_path ? Media::url($i->image_path) : null,
            ])->all(),
            'totals' => array_values(array_filter([
                ['Subtotal', self::inr($order->subtotal)],
                $order->discount_total > 0 ? ['Discount'.($order->discount_code ? " ({$order->discount_code})" : ''), '-'.self::inr($order->discount_total)] : null,
                ['Shipping'.($order->shipping_method ? " ({$order->shipping_method})" : ''), $order->shipping_total > 0 ? self::inr($order->shipping_total) : 'Free'],
                $order->cod_fee > 0 ? ['Cash on delivery fee', self::inr($order->cod_fee)] : null,
                [$order->prices_include_tax ? 'Includes GST' : 'GST', self::inr($order->tax_total)],
            ])),
            'total' => self::inr($order->total),
            'address' => array_values(array_filter([
                $address['name'] ?? null,
                $address['line1'] ?? null,
                $address['line2'] ?? null,
                trim(($address['city'] ?? '').', '.($address['state'] ?? '').' '.($address['pincode'] ?? ''), ', '),
                ! empty($address['phone']) ? '+91 '.$address['phone'] : null,
            ])),
            'payment' => match ($order->payment_method) {
                'cod' => 'Cash on delivery',
                'manual' => 'Paid directly to the store',
                default => ucfirst((string) $order->payment_method),
            },
            'statusUrl' => $order->public_token ? $this->storeUrl('/orders/'.$order->public_token) : $this->storeUrl(),
        ];
    }
}
