<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Order;
use App\Storefront\OrderPresenter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The page a customer lands on after ordering. Access is by the order's long
 * random token, so there is no account and no way to guess another order.
 */
class OrderStatusController extends StorefrontBase
{
    public function __invoke(Request $request, string $token, OrderPresenter $presenter): Response
    {
        $order = Order::query()->where('public_token', $token)->with(['items', 'fulfillments'])->first();

        if (! $order || strlen($token) < 20) {
            return $this->notFound($request);
        }

        return $this->renderType($request, 'order_status', [
            'order' => $presenter->detail($order),
        ], ['title' => "Order #{$order->number} - ".$this->store($request)->name]);
    }
}
