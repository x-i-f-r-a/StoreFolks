<?php

namespace App\Apps\MetaPixel;

use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Meta (Facebook and Instagram) tracking for a store: its settings, the customer details Meta may match on (always
 * hashed, never sent in the clear) and the server-side Conversions API call. Browser events carry the same event id as
 * the server ones so Meta counts each purchase once.
 */
class Meta
{
    private const GRAPH = 'https://graph.facebook.com/v23.0';

    public function __construct(private AppInstaller $settings) {}

    public function pixelId(Store $store): ?string
    {
        $id = trim((string) $this->settings->setting($store, 'meta-pixel', 'pixel_id'));

        return preg_match('/^\d{8,20}$/', $id) ? $id : null;
    }

    private function token(Store $store): string
    {
        return trim((string) $this->settings->setting($store, 'meta-pixel', 'access_token'));
    }

    public function flag(Store $store, string $key, bool $default = true): bool
    {
        return (bool) $this->settings->setting($store, 'meta-pixel', $key, $default);
    }

    /** Hash as Meta asks: trimmed, lower case, SHA-256. */
    private function h(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        return $value === '' ? null : hash('sha256', $value);
    }

    /**
     * What identifies the shopper to Meta, as hashes, plus the browser's own ids. Everything is optional.
     *
     * @return array<string, mixed>
     */
    public function userData(?Order $order, ?Request $request): array
    {
        $a = $order?->shipping_address ?? [];
        [$first, $last] = array_pad(explode(' ', trim((string) ($a['name'] ?? '')), 2), 2, '');
        $phone = preg_replace('/\D/', '', (string) ($order?->phone ?? ($a['phone'] ?? '')));

        return array_filter([
            'em' => $this->h($order?->email),
            'ph' => $phone !== '' ? hash('sha256', strlen($phone) === 10 ? '91'.$phone : $phone) : null,
            'fn' => $this->h($first),
            'ln' => $this->h($last),
            'ct' => $this->h(str_replace(' ', '', (string) ($a['city'] ?? ''))),
            'st' => $this->h(str_replace(' ', '', (string) ($a['state'] ?? ''))),
            'zp' => $this->h($a['pincode'] ?? null),
            'country' => $this->h($order ? 'in' : null),
            'external_id' => $order?->customer_id ? $this->h((string) $order->customer_id) : null,
            'client_ip_address' => $request?->ip(),
            'client_user_agent' => $request?->userAgent(),
            'fbp' => $request?->cookie('_fbp'),
            'fbc' => $request?->cookie('_fbc') ?: ($request?->query('fbclid') ? 'fb.1.'.now()->getTimestampMs().'.'.$request->query('fbclid') : null),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Send one event to the Conversions API after the shopper's page has been sent, so it never slows a page down and a
     * Meta outage never reaches a checkout. A failure is only logged.
     *
     * @param  array<string, mixed>  $event  name, id, data (custom data), user (userData), url
     */
    public function send(Store $store, array $event): void
    {
        $pixel = $this->pixelId($store);
        $token = $this->token($store);

        if (! $pixel || $token === '') {
            return;
        }

        $body = array_filter([
            'data' => [[
                'event_name' => $event['name'],
                'event_time' => now()->getTimestamp(),
                'event_id' => $event['id'],
                'action_source' => 'website',
                'event_source_url' => $event['url'] ?? null,
                'user_data' => (object) ($event['user'] ?? []),
                'custom_data' => (object) ($event['data'] ?? []),
            ]],
            'test_event_code' => trim((string) $this->settings->setting($store, 'meta-pixel', 'test_event_code')) ?: null,
        ]);

        $call = function () use ($pixel, $token, $body) {
            try {
                $r = Http::timeout(10)->withToken($token)->asJson()->post(self::GRAPH."/$pixel/events", $body);

                if (! $r->successful()) {
                    report(new \RuntimeException('Meta Conversions API refused an event: HTTP '.$r->status().' '.mb_substr((string) $r->body(), 0, 300)));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        };

        // In a web request it waits until the shopper has their page; from the scheduler or a console there is no page to wait for.
        app()->runningInConsole() ? $call() : dispatch($call)->afterResponse();
    }

    /**
     * The "custom data" Meta expects for a purchase or a checkout.
     *
     * @param  array<int, array{id: int|string, quantity: int, price: int}>  $lines  price in paise
     * @return array<string, mixed>
     */
    public function commerceData(array $lines, int $valuePaise, ?string $orderNumber = null): array
    {
        return array_filter([
            'currency' => 'INR',
            'value' => round($valuePaise / 100, 2),
            'content_type' => 'product',
            'content_ids' => array_map(fn ($l) => (string) $l['id'], $lines),
            'contents' => array_map(fn ($l) => ['id' => (string) $l['id'], 'quantity' => $l['quantity'], 'item_price' => round($l['price'] / 100, 2)], $lines),
            'num_items' => array_sum(array_column($lines, 'quantity')),
            'order_id' => $orderNumber,
        ], fn ($v) => $v !== null);
    }

    /** @return array<int, array{id: int, quantity: int, price: int}> */
    public function orderLines(Order $order): array
    {
        return $order->items()->get()->map(fn ($i) => ['id' => $i->product_id ?? $i->id, 'quantity' => (int) $i->quantity, 'price' => (int) $i->price])->all();
    }
}
