<?php

namespace App\Mail\Store;

/** Tells the merchant a new order came in from the online store. */
class NewOrderAlert extends OrderMailable
{
    protected function subjectLine(): string
    {
        return "New order #{$this->order->number} · ".self::inr($this->order->total);
    }

    protected function template(): string
    {
        return 'mail.store.new-order-alert';
    }

    protected function data(): array
    {
        return $this->orderData() + [
            'adminUrl' => route('orders.show', $this->order),
            'customer' => array_values(array_filter([
                $this->order->shipping_address['name'] ?? null,
                $this->order->email,
                $this->order->phone ? '+91 '.$this->order->phone : null,
            ])),
        ];
    }
}
