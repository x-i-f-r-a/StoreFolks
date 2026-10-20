<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Store;
use App\Payments\PaymentFlow;
use App\Payments\PaymentRegistry;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Payment providers call this when a payment finishes, even if the shopper closed the tab. The webhook
 * is only a nudge: the gateway checks its signature, and the order is then settled by asking the provider.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, string $slug, PaymentRegistry $registry, PaymentFlow $payments): Response
    {
        $store = Store::query()->where('slug', $slug)->first();
        $driver = $store ? $registry->find($gateway, $store) : null;

        abort_unless($driver, 404);

        app(CurrentStore::class)->set($store);

        $reference = $driver->webhookReference($request, $store);

        if ($reference !== null && ($order = Order::query()->where('payment_method', $gateway)->where('payment_reference', $reference)->first())) {
            $payments->settle($order, $store);
        }

        // Always 200 for a valid call, so the provider stops retrying; bad signatures just do nothing.
        return response('', $reference === null ? 400 : 200);
    }
}
