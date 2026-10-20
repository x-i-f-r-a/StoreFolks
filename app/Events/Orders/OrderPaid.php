<?php

namespace App\Events\Orders;

use App\Models\Order;
use App\Platform\Apps\StoreEvent;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An order's payment was received: online payment confirmed, cash collected, or marked paid by the merchant. */
class OrderPaid implements ShouldDispatchAfterCommit, StoreEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}

    public function storeId(): int
    {
        return $this->order->store_id;
    }
}
