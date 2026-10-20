<?php

namespace App\Events;

use App\Platform\Apps\StoreEvent;
use Illuminate\Foundation\Events\Dispatchable;

/** A shopper put something in their cart. Prices are paise. */
class CartItemAdded implements StoreEvent
{
    use Dispatchable;

    public function __construct(
        public int $store,
        public int $productId,
        public int $variantId,
        public string $title,
        public int $quantity,
        public int $price,
    ) {}

    public function storeId(): int
    {
        return $this->store;
    }
}
