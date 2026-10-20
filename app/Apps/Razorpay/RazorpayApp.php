<?php

namespace App\Apps\Razorpay;

use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;

class RazorpayApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->paymentGateway('razorpay', 'UPI, cards and netbanking', RazorpayGateway::class);
    }
}
