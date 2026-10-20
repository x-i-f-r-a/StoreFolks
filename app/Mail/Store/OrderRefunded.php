<?php

namespace App\Mail\Store;

use App\Models\Order;
use App\Models\Refund;

class OrderRefunded extends OrderMailable
{
    public function __construct(Order $order, public Refund $refund)
    {
        parent::__construct($order);
    }

    protected function subjectLine(): string
    {
        return 'Refund of '.self::inr($this->refund->amount)." for order #{$this->order->number}";
    }

    protected function template(): string
    {
        return 'mail.store.order-refunded';
    }

    protected function data(): array
    {
        return $this->orderData() + [
            'amount' => self::inr($this->refund->amount),
            'reason' => $this->refund->reason,
            'method' => $this->order->payment_method === 'cod' ? 'to you directly by the store' : 'to your original payment method',
        ];
    }
}
