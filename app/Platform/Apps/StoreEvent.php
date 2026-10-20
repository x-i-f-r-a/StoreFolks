<?php

namespace App\Platform\Apps;

/** An event that happened inside one store. Lets the platform decide, per store, whether an app should hear it. */
interface StoreEvent
{
    public function storeId(): int;
}
