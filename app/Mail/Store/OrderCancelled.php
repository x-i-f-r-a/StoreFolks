<?php

namespace App\Mail\Store;

class OrderCancelled extends OrderMailable
{
    protected function subjectLine(): string
    {
        return "Order #{$this->order->number} has been cancelled";
    }

    protected function template(): string
    {
        return 'mail.store.order-cancelled';
    }

    protected function data(): array
    {
        return $this->orderData() + [
            'reason' => $this->order->cancel_reason,
            'refunded' => $this->order->refunded_total > 0 ? self::inr($this->order->refunded_total) : null,
        ];
    }
}
