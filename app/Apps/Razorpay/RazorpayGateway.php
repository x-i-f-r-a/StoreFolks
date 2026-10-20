<?php

namespace App\Apps\Razorpay;

use App\Models\Order;
use App\Models\Store;
use App\Payments\PaymentFailed;
use App\Payments\PaymentGateway;
use App\Payments\PaymentStart;
use App\Payments\PaymentStatus;
use App\Platform\Apps\AppInstaller;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Razorpay Payment Links: the shopper pays on Razorpay's own page, so no card data or scripts touch our pages. */
class RazorpayGateway implements PaymentGateway
{
    private const API = 'https://api.razorpay.com/v1';

    public function __construct(private AppInstaller $settings) {}

    public function ready(Store $store): bool
    {
        return filled($this->key($store, 'key_id')) && filled($this->key($store, 'key_secret'));
    }

    public function start(Order $order, Store $store, string $returnUrl): PaymentStart
    {
        $address = $order->shipping_address ?? [];

        $link = $this->http($store)->post(self::API.'/payment_links', array_filter([
            'amount' => $order->total,
            'currency' => $order->currency,
            'reference_id' => $this->reference($order),
            'description' => "Order #{$order->number} at {$store->name}",
            'customer' => array_filter(['name' => $address['name'] ?? null, 'email' => $order->email, 'contact' => $order->phone ? '+91'.$order->phone : null]),
            'notify' => ['sms' => false, 'email' => false],
            'callback_url' => $returnUrl,
            'callback_method' => 'get',
            // Razorpay needs at least 15 minutes; the order itself is released later by the platform.
            'expire_by' => now()->addMinutes(120)->timestamp,
        ]));

        if (! $link->successful() || ! $link->json('short_url')) {
            $this->fail($link, 'start');
        }

        return new PaymentStart($link->json('short_url'), $link->json('id'));
    }

    public function status(Order $order, Store $store): PaymentStatus
    {
        $link = $this->http($store)->get(self::API.'/payment_links/'.$order->payment_reference);

        if (! $link->successful()) {
            $this->fail($link, 'status');
        }

        return match ($link->json('status')) {
            'paid' => PaymentStatus::paid($link->json('payments.0.payment_id')),
            'cancelled', 'expired' => PaymentStatus::failed(),
            default => PaymentStatus::pending(),
        };
    }

    public function refund(Order $order, Store $store, int $amount): string
    {
        if (! $order->payment_txn) {
            throw new PaymentFailed('This payment has no Razorpay payment id on record. Refund it in your Razorpay dashboard and record it by hand.');
        }

        $refund = $this->http($store)->post(self::API."/payments/{$order->payment_txn}/refund", ['amount' => $amount]);

        if (! $refund->successful()) {
            $this->fail($refund, 'refund');
        }

        return (string) $refund->json('id');
    }

    public function webhookReference(Request $request, Store $store): ?string
    {
        $secret = (string) $this->key($store, 'webhook_secret');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, (string) $request->header('X-Razorpay-Signature'))) {
            return null;
        }

        return $request->json('event') === 'payment_link.paid' ? $request->json('payload.payment_link.entity.id') : null;
    }

    private function http(Store $store): PendingRequest
    {
        return Http::withBasicAuth((string) $this->key($store, 'key_id'), (string) $this->key($store, 'key_secret'))
            ->acceptJson()->asJson()->timeout(15);
    }

    private function key(Store $store, string $name): mixed
    {
        return $this->settings->setting($store, 'razorpay', $name);
    }

    /** Unique per store and order; Razorpay allows 40 characters. */
    private function reference(Order $order): string
    {
        return "sf{$order->store_id}-{$order->number}";
    }

    private function fail($response, string $step): never
    {
        // Logged for the team without the keys; the person sees a plain sentence.
        report(new \RuntimeException("Razorpay $step failed: HTTP {$response->status()} ".$response->json('error.description', '')));

        throw new PaymentFailed($response->status() === 401 ? 'Razorpay rejected the saved keys. Check them in Apps, Razorpay.' : 'Razorpay could not complete that request. Please try again.');
    }
}
