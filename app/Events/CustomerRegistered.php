<?php

namespace App\Events;

use App\Models\Customer;
use App\Platform\Apps\StoreEvent;
use Illuminate\Foundation\Events\Dispatchable;

/** A shopper created an account on a store. */
class CustomerRegistered implements StoreEvent
{
    use Dispatchable;

    public function __construct(public Customer $customer) {}

    public function storeId(): int
    {
        return $this->customer->store_id;
    }
}
