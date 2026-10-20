<?php

namespace App\Apps\Cashfree;

use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;

class CashfreeApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->paymentGateway('cashfree', 'UPI, cards and netbanking', CashfreeGateway::class);
    }
}
