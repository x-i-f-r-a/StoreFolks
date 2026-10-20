<?php

namespace App\Events\Orders;

use App\Models\Fulfillment;
use App\Models\Order;
use App\Platform\Apps\StoreEvent;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Some or all items of an order were sent. */
class OrderFulfilled implements ShouldDispatchAfterCommit, StoreEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public Fulfillment $fulfillment, public bool $notifyCustomer = true) {}

    public function storeId(): int
    {
        return $this->order->store_id;
    }
}
