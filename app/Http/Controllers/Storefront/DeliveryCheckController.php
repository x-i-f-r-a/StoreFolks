<?php

namespace App\Http\Controllers\Storefront;

use App\Payments\PaymentContext;
use App\Payments\PaymentRegistry;
use App\Services\OrderPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What a shopper wants to know before buying: what delivery to their PIN code costs, and whether cash on delivery is possible there.
 * Only the store's own rules are consulted; nothing is promised that checkout would refuse.
 */
class DeliveryCheckController extends StorefrontBase
{
    public function __invoke(Request $request, OrderPricing $pricing, PaymentRegistry $gateways): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'product' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
        ]);

        $store = $this->store($request);
        $amount = (int) ($data['amount'] ?? 0);
        $context = new PaymentContext($amount, null, $data['pin'], null, null, isset($data['product']) ? [(int) $data['product']] : []);

        $cod = collect($gateways->methods($store, $context))->firstWhere('id', 'cod');
        $refused = collect($gateways->unavailable($store, $context))->firstWhere('id', 'cod');

        return response()->json([
            'pin' => $data['pin'],
            'shipping' => array_map(fn ($r) => ['name' => $r->name, 'price' => $r->price], $pricing->ratesFor($amount)),
            // Shown only when the store offers cash on delivery at all.
            'cod' => $cod || $refused ? ['available' => (bool) $cod, 'fee' => (int) ($cod['fee'] ?? 0), 'reason' => $refused['reason'] ?? null] : null,
        ]);
    }
}
