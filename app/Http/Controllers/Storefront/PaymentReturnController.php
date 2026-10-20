<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Order;
use App\Payments\PaymentFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Where the shopper lands after the payment page. We ask the provider what happened; the address itself proves nothing. */
class PaymentReturnController
{
    public function __invoke(Request $request, string $token, PaymentFlow $payments): RedirectResponse
    {
        $order = Order::query()->where('public_token', $token)->firstOrFail();

        $payments->settle($order, $request->attributes->get('storefront.store'));

        return redirect('/orders/'.$order->public_token);
    }
}
