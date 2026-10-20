<?php

namespace App\Apps\Restaurant\Listeners;

use App\Apps\Restaurant\Kitchen;
use App\Events\Orders\OrderPlaced;
use App\Support\CurrentStore;

/** Every food order, from the store or the counter, lands on the kitchen board. */
class OpenTicket
{
    public function __construct(private Kitchen $kitchen) {}

    public function handle(OrderPlaced $event): void
    {
        app(CurrentStore::class)->set($event->order->store);

        if ($this->kitchen->open($event->order) && $event->order->source !== 'pos') {
            // So the menu can show "your order" to the shopper who just placed it.
            session(['restaurant.last' => $event->order->public_token]);
        }
    }
}
