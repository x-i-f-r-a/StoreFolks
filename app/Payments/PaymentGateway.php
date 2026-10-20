<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\Request;

/**
 * What a payment app provides. The checkout, order screens and refunds talk only to this; they never
 * know which provider is behind it. Every method may throw PaymentFailed, which is shown to the shopper
 * or merchant in plain words and never carries a key or a provider response.
 */
interface PaymentGateway
{
    /** Ready for this store: the app is on and its keys are saved. */
    public function ready(Store $store): bool;

    /** Create the payment and return the address of the provider's secure page for the shopper. */
    public function start(Order $order, Store $store, string $returnUrl): PaymentStart;

    /** Ask the provider what happened to this order's payment. Never trust the shopper's browser for this. */
    public function status(Order $order, Store $store): PaymentStatus;

    /** Return $amount paise to the shopper's payment method. Returns the provider's refund id. */
    public function refund(Order $order, Store $store, int $amount): string;

    /**
     * Read a webhook the provider sent. Returns the order reference it is about, or null when the
     * signature is wrong or the event is not one we act on. The result is only a hint: the order is
     * settled by asking status().
     */
    public function webhookReference(Request $request, Store $store): ?string;
}
