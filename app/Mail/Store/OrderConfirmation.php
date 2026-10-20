<?php

namespace App\Mail\Store;

/** "Thanks for your order" to the shopper. */
class OrderConfirmation extends OrderMailable
{
    protected function subjectLine(): string
    {
        return "Order #{$this->order->number} confirmed";
    }

    protected function template(): string
    {
        return 'mail.store.order-confirmation';
    }

    protected function data(): array
    {
        return $this->orderData();
    }
}
