<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Store;
use App\Services\OrderService;
use App\Storefront\Seo;
use App\Support\CurrentStore;

/** Moves an order through online payment: send the shopper off, settle on return or webhook, refund, expire. */
class PaymentFlow
{
    /** Unpaid online orders hold stock; after this long the stock goes back. */
    public const HOLD_MINUTES = 90;

    public function __construct(private PaymentRegistry $registry, private OrderService $orders) {}

    public function isOnline(Order $order): bool
    {
        return $this->registry->knows($order->payment_method);
    }

    /** The address of the provider's payment page for this order. */
    public function begin(Order $order, Store $store): string
    {
        $gateway = $this->registry->find($order->payment_method, $store) ?? throw new PaymentFailed('That payment method is not available right now.');

        $start = $gateway->start($order, $store, app(Seo::class)->baseUrl($store).'/payments/return/'.$order->public_token);
        $order->update(['payment_reference' => $start->reference]);
        $this->orders->event($order, 'payment', 'Sent to the payment page. Waiting for payment.');

        return $start->url;
    }

    /** Ask the provider and update the order. Safe to call any number of times, from the return page, the webhook or the clock. */
    public function settle(Order $order, Store $store): PaymentStatus
    {
        if ($order->payment_status !== 'pending') {
            return $order->payment_status === 'paid' ? PaymentStatus::paid($order->payment_txn) : PaymentStatus::pending();
        }

        $gateway = $this->registry->find($order->payment_method, $store);

        if (! $gateway || ! $order->payment_reference) {
            return PaymentStatus::pending();
        }

        try {
            $status = $gateway->status($order, $store);
        } catch (PaymentFailed $e) {
            report($e);

            return PaymentStatus::pending();
        }

        if (! $status->isPaid()) {
            return $status;
        }

        if ($order->isCancelled()) {
            $this->orders->event($order, 'payment', 'Payment arrived after this order was cancelled. Refund it in your payment provider.');

            return $status;
        }

        $order->update(['payment_txn' => $status->txn]);
        $this->orders->markPaid($order);

        return $status;
    }

    /** Send the money back first; the refund is recorded only if the provider accepted it. */
    public function refund(Order $order, Store $store, int $amount): ?string
    {
        if (! $this->isOnline($order) || $order->payment_status === 'pending') {
            return null;
        }

        $gateway = $this->registry->find($order->payment_method, $store) ?? throw new PaymentFailed('The payment app for this order is switched off. Turn it on to refund, or refund from your payment provider and record it by hand.');

        return $gateway->refund($order, $store, $amount);
    }

    /** Cancel online orders nobody paid for, returning their stock. Returns how many. */
    public function expireUnpaid(): int
    {
        $count = 0;

        $orders = Order::query()->withoutGlobalScopes()
            ->whereIn('payment_method', $this->registry->ids())
            ->where('payment_status', 'pending')->where('status', 'open')
            ->where('placed_at', '<', now()->subMinutes(self::HOLD_MINUTES))
            ->limit(200)->get();

        foreach ($orders as $order) {
            $store = Store::query()->find($order->store_id);
            app(CurrentStore::class)->set($store);

            if (! $store || $this->settle($order, $store)->isPaid()) {
                continue;
            }

            $this->orders->cancel($order->fresh(), 'Payment not completed', notifyCustomer: false);
            $count++;
        }

        app(CurrentStore::class)->set(null);

        return $count;
    }
}
