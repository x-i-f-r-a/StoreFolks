<?php

namespace App\Apps\StoreCredit\Listeners;

use App\Apps\StoreCredit\CreditService;
use App\Events\Orders\OrderCancelled;
use App\Support\CurrentStore;

class CreditListener
{
    public function __construct(private CreditService $credit) {}

    public function cancelled(OrderCancelled $event): void
    {
        app(CurrentStore::class)->set($event->order->store);
        $this->credit->releaseForCancelled($event->order);
    }
}
