<?php

namespace App\Apps\Cashfree;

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

/**
 * Cashfree orders with the hosted payment page, so no card data or scripts touch our pages.
 * StoreFolks Pay extends this class and sends the partner headers instead (see headers()).
 */
class CashfreeGateway implements PaymentGateway
{
    private const VERSION = '2023-08-01';

    protected string $appId = 'cashfree';

    public function __construct(protected AppInstaller $settings) {}

    public function ready(Store $store): bool
    {
        return $this->credentials($store)['id'] !== '' && $this->credentials($store)['secret'] !== '';
    }

    /** @return array{id: string, secret: string, live: bool} */
    protected function credentials(Store $store): array
    {
        return [
            'id' => (string) $this->settings->setting($store, $this->appId, 'client_id', ''),
            'secret' => (string) $this->settings->setting($store, $this->appId, 'client_secret', ''),
            'live' => $this->live($store),
        ];
    }

    protected function live(Store $store): bool
    {
        return $this->settings->setting($store, $this->appId, 'mode', 'test') === 'live';
    }

    /** @return array<string, string> How this store proves who it is to Cashfree. */
    protected function headers(Store $store): array
    {
        $c = $this->credentials($store);

        return ['x-client-id' => $c['id'], 'x-client-secret' => $c['secret']];
    }

    public function start(Order $order, Store $store, string $returnUrl): PaymentStart
    {
        $address = $order->shipping_address ?? [];
        $reference = $this->reference($order);
        $notify = route('internal.payments.webhook', [$this->gatewayId(), $store->slug]);

        $created = $this->http($store)->post($this->base($store).'/orders', [
            'order_id' => $reference,
            'order_amount' => round($order->total / 100, 2),
            'order_currency' => $order->currency,
            'customer_details' => [
                'customer_id' => 'c'.$order->id,
                'customer_name' => $address['name'] ?? 'Customer',
                'customer_email' => (string) $order->email,
                'customer_phone' => (string) $order->phone,
            ],
            // Cashfree only accepts https addresses here; locally the shopper is still sent back by the return address.
            'order_meta' => array_filter(['return_url' => $returnUrl, 'notify_url' => str_starts_with($notify, 'https://') ? $notify : null]),
            'order_expiry_time' => now()->addMinutes(120)->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);

        if (! $created->successful() || ! $created->json('payment_session_id')) {
            $this->fail($created, 'start');
        }

        $host = $this->live($store) ? 'payments.cashfree.com' : 'payments-test.cashfree.com';

        return new PaymentStart("https://$host/order/#".$created->json('payment_session_id'), $reference);
    }

    public function status(Order $order, Store $store): PaymentStatus
    {
        $found = $this->http($store)->get($this->base($store).'/orders/'.$order->payment_reference);

        if (! $found->successful()) {
            $this->fail($found, 'status');
        }

        return match ($found->json('order_status')) {
            'PAID' => PaymentStatus::paid($order->payment_reference),
            'EXPIRED', 'TERMINATED', 'TERMINATION_REQUESTED' => PaymentStatus::failed(),
            default => PaymentStatus::pending(),
        };
    }

    public function refund(Order $order, Store $store, int $amount): string
    {
        $refund = $this->http($store)->post($this->base($store).'/orders/'.$order->payment_reference.'/refunds', [
            'refund_amount' => round($amount / 100, 2),
            'refund_id' => "r{$order->id}-".now()->timestamp,
        ]);

        if (! $refund->successful()) {
            $this->fail($refund, 'refund');
        }

        return (string) ($refund->json('cf_refund_id') ?? $refund->json('refund_id'));
    }

    public function webhookReference(Request $request, Store $store): ?string
    {
        $secret = $this->credentials($store)['secret'];
        $expected = base64_encode(hash_hmac('sha256', $request->header('x-webhook-timestamp').$request->getContent(), $secret, true));

        if ($secret === '' || ! hash_equals($expected, (string) $request->header('x-webhook-signature'))) {
            return null;
        }

        return $request->json('type') === 'PAYMENT_SUCCESS_WEBHOOK' ? $request->json('data.order.order_id') : null;
    }

    protected function gatewayId(): string
    {
        return $this->appId;
    }

    private function base(Store $store): string
    {
        return $this->live($store) ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg';
    }

    private function http(Store $store): PendingRequest
    {
        return Http::withHeaders($this->headers($store) + ['x-api-version' => self::VERSION])
            ->acceptJson()->asJson()->timeout(15);
    }

    /** Unique per store and order; Cashfree allows 50 characters. */
    private function reference(Order $order): string
    {
        return "sf{$order->store_id}-{$order->number}";
    }

    private function fail($response, string $step): never
    {
        report(new \RuntimeException("Cashfree $step failed: HTTP {$response->status()} ".$response->json('message', '')));

        throw new PaymentFailed(in_array($response->status(), [401, 403], true) ? 'Cashfree rejected the saved keys. Check them in Apps, Cashfree.' : 'Cashfree could not complete that request. Please try again.');
    }
}
