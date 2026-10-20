<?php

namespace App\Mail\Store;

use App\Models\Fulfillment;
use App\Models\Order;

/** Items are on their way, with tracking when the merchant entered it. */
class OrderShipped extends OrderMailable
{
    public function __construct(Order $order, public Fulfillment $fulfillment)
    {
        parent::__construct($order);
    }

    protected function subjectLine(): string
    {
        return $this->order->fulfillment_status === 'fulfilled'
            ? "Your order #{$this->order->number} is on its way"
            : "Part of your order #{$this->order->number} is on its way";
    }

    protected function template(): string
    {
        return 'mail.store.order-shipped';
    }

    protected function data(): array
    {
        $shipped = collect($this->fulfillment->items ?? [])->pluck('quantity', 'order_item_id');
        $data = $this->orderData();
        $data['shippedItems'] = $this->order->items
            ->filter(fn ($i) => $shipped->has($i->id))
            ->map(fn ($i) => ['title' => $i->title, 'variant' => $i->variant_title, 'quantity' => (int) $shipped[$i->id]])
            ->values()->all();
        $data['tracking'] = array_filter([
            'company' => $this->fulfillment->tracking_company,
            'number' => $this->fulfillment->tracking_number,
            // Only real web links become a button.
            'url' => preg_match('#^https?://#i', (string) $this->fulfillment->tracking_url) ? $this->fulfillment->tracking_url : null,
        ]);
        $data['complete'] = $this->order->fulfillment_status === 'fulfilled';

        return $data;
    }
}
