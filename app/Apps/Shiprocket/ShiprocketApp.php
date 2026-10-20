<?php

namespace App\Apps\Shiprocket;

use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;

class ShiprocketApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->shippingCarrier('shiprocket', 'Shiprocket', ShiprocketCarrier::class);
    }
}
