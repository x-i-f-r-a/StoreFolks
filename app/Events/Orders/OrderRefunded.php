<?php

namespace App\Events\Orders;

use App\Models\Order;
use App\Models\Refund;
use App\Platform\Apps\StoreEvent;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A refund was recorded on an order (the money itself goes back through the merchant's payment account). */
class OrderRefunded implements ShouldDispatchAfterCommit, StoreEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public Refund $refund, public bool $notifyCustomer = true) {}

    public function storeId(): int
    {
        return $this->order->store_id;
    }
}
