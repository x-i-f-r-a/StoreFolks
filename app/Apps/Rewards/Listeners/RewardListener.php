<?php

namespace App\Apps\Rewards\Listeners;

use App\Apps\Rewards\RewardService;
use App\Events\CustomerRegistered;
use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderPaid;
use App\Events\Orders\OrderRefunded;
use App\Support\CurrentStore;

/** Keeps coins in step with what happens to orders and accounts. Each handler runs only for stores that have the app on. */
class RewardListener
{
    public function __construct(private RewardService $rewards) {}

    public function paid(OrderPaid $event): void
    {
        app(CurrentStore::class)->set($event->order->store);
        $this->rewards->award($event->order);
    }

    public function refunded(OrderRefunded $event): void
    {
        app(CurrentStore::class)->set($event->order->store);
        $this->rewards->reverse($event->order);
    }

    public function cancelled(OrderCancelled $event): void
    {
        app(CurrentStore::class)->set($event->order->store);
        $this->rewards->reverse($event->order);
        $this->rewards->releaseForCancelled($event->order);
    }

    public function registered(CustomerRegistered $event): void
    {
        app(CurrentStore::class)->set($event->customer->store);
        $this->rewards->signup($event->customer);
    }
}
