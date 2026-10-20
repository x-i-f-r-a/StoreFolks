<?php

namespace App\Events\Orders;

use App\Models\Order;
use App\Platform\Apps\StoreEvent;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An order was created, from the storefront or by the merchant. Fired only once the order is saved for good. */
class OrderPlaced implements ShouldDispatchAfterCommit, StoreEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public bool $notifyCustomer = true) {}

    public function storeId(): int
    {
        return $this->order->store_id;
    }
}
