<?php

namespace App\Mail\Store;

use App\Models\Order;

/** The restaurant tells the customer their food is on its way (delivery) or ready to collect (takeaway). */
class KitchenUpdate extends OrderMailable
{
    public function __construct(Order $order, public string $type)
    {
        parent::__construct($order);
    }

    protected function subjectLine(): string
    {
        return $this->type === 'delivery'
            ? "Your order #{$this->order->number} is out for delivery"
            : "Your order #{$this->order->number} is ready to collect";
    }

    protected function template(): string
    {
        return 'mail.store.kitchen-update';
    }

    protected function data(): array
    {
        return $this->orderData() + ['type' => $this->type];
    }
}
