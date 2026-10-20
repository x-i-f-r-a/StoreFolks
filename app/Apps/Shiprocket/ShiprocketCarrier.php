<?php

namespace App\Apps\Shiprocket;

use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Shipping\Booking;
use App\Shipping\Parcel;
use App\Shipping\ShippingCarrier;
use App\Shipping\ShippingFailed;
use App\Shipping\TrackingStatus;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Shiprocket with the merchant's own account: create the order, pick a courier (their default rules, or the cheapest
 * Shiprocket suggests), get the AWB and label, and ask for pickup. Shiprocket logins last days, so the token is kept.
 */
class ShiprocketCarrier implements ShippingCarrier
{
    private const API = 'https://apiv2.shiprocket.in/v1/external';

    public function __construct(private AppInstaller $settings) {}

    public function ready(Store $store): bool
    {
        return filled($this->get($store, 'email')) && filled($this->get($store, 'password')) && filled($this->get($store, 'pickup_location'));
    }

    public function book(Order $order, Store $store, Parcel $parcel, int $sequence): Booking
    {
        $a = $order->shipping_address ?? [];
        [$first, $last] = array_pad(explode(' ', trim((string) ($a['name'] ?? 'Customer')), 2), 2, '');

        $created = $this->call($store, 'post', '/orders/create/adhoc', [
            'order_id' => $sequence > 1 ? "{$order->number}-$sequence" : (string) $order->number,
            'order_date' => ($order->placed_at ?? now())->format('Y-m-d H:i'),
            'pickup_location' => (string) $this->get($store, 'pickup_location'),
            'billing_customer_name' => $first,
            'billing_last_name' => $last,
            'billing_address' => trim(($a['line1'] ?? '').' '.($a['line2'] ?? '')),
            'billing_city' => $a['city'] ?? '',
            'billing_pincode' => $a['pincode'] ?? '',
            'billing_state' => $a['state'] ?? '',
            'billing_country' => 'India',
            'billing_email' => (string) $order->email,
            'billing_phone' => $order->phone ?? ($a['phone'] ?? ''),
            'shipping_is_billing' => true,
            'order_items' => array_map(fn ($l) => ['name' => $l['title'], 'sku' => $l['sku'] ?: 'item', 'units' => $l['quantity'], 'selling_price' => round($l['price'] / 100, 2)], $parcel->lines),
            'payment_method' => $order->payment_method === 'cod' ? 'COD' : 'Prepaid',
            'sub_total' => round(($order->payment_method === 'cod' ? $order->total : $parcel->value()) / 100, 2),
            'length' => $parcel->box['length'],
            'breadth' => $parcel->box['breadth'],
            'height' => $parcel->box['height'],
            'weight' => round($parcel->weightGrams / 1000, 3),
        ], 'create the order');

        $shipmentId = $created['shipment_id'] ?? null;

        if (! $shipmentId) {
            throw new ShippingFailed('Shiprocket did not accept the order. Check the pickup location name and the customer address.');
        }

        $assigned = $this->call($store, 'post', '/courier/assign/awb', array_filter(['shipment_id' => $shipmentId, 'courier_id' => $this->get($store, 'courier_id') ?: null]), 'choose a courier');
        $awb = $assigned['response']['data']['awb_code'] ?? null;

        if (! $awb) {
            throw new ShippingFailed($assigned['message'] ?? 'Shiprocket could not assign a courier to this order. Check your wallet balance and that the PIN code is serviceable.');
        }

        // Pickup and label are conveniences: the shipment already exists, so a failure here must not undo it.
        $label = null;

        try {
            $this->call($store, 'post', '/courier/generate/pickup', ['shipment_id' => [$shipmentId]], 'ask for pickup');
            $label = $this->call($store, 'post', '/courier/generate/label', ['shipment_id' => [$shipmentId]], 'make the label')['label_url'] ?? null;
        } catch (ShippingFailed $e) {
            report($e);
        }

        return new Booking(
            company: (string) ($assigned['response']['data']['courier_name'] ?? 'Shiprocket'),
            awb: (string) $awb,
            trackingUrl: 'https://shiprocket.co/tracking/'.$awb,
            labelUrl: is_string($label) ? $label : null,
            reference: (string) $shipmentId,
        );
    }

    public function track(Fulfillment $fulfillment, Store $store): TrackingStatus
    {
        $data = $this->call($store, 'get', '/courier/track/awb/'.rawurlencode((string) $fulfillment->tracking_number), [], 'check tracking')['tracking_data'] ?? [];
        $latest = $data['shipment_track'][0]['current_status'] ?? null;
        $text = strtolower((string) $latest);

        // Shiprocket's own status wording; anything unknown stays "in transit" rather than guessing delivered.
        $state = match (true) {
            str_contains($text, 'rto') || str_contains($text, 'return') => 'returned',
            str_contains($text, 'delivered') => 'delivered',
            str_contains($text, 'out for delivery') => 'out_for_delivery',
            $text === '' || str_contains($text, 'new') || str_contains($text, 'pickup') => 'booked',
            default => 'in_transit',
        };

        return new TrackingStatus($state, $latest ? (string) $latest : null);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(Store $store, string $method, string $path, array $body, string $doing): array
    {
        $response = $this->http($store)->{$method}(self::API.$path, $body);

        // The saved token may have expired: log in again once and retry.
        if ($response->status() === 401) {
            Cache::forget($this->tokenKey($store));
            $response = $this->http($store)->{$method}(self::API.$path, $body);
        }

        if (! $response->successful()) {
            $this->fail($response, $doing);
        }

        return (array) $response->json();
    }

    private function http(Store $store): PendingRequest
    {
        return Http::withToken($this->token($store))->acceptJson()->asJson()->timeout(25);
    }

    private function token(Store $store): string
    {
        return Cache::remember($this->tokenKey($store), now()->addDays(8), function () use ($store) {
            $login = Http::acceptJson()->asJson()->timeout(20)->post(self::API.'/auth/login', ['email' => $this->get($store, 'email'), 'password' => $this->get($store, 'password')]);

            if (! $login->successful() || ! $login->json('token')) {
                throw new ShippingFailed('Shiprocket did not accept the saved email and password. Use the API user you created in Shiprocket (Settings, API), not your normal login.');
            }

            return (string) $login->json('token');
        });
    }

    private function tokenKey(Store $store): string
    {
        return "shiprocket:token:{$store->id}:".md5((string) $this->get($store, 'email').(string) $this->get($store, 'password'));
    }

    private function get(Store $store, string $key): mixed
    {
        return $this->settings->setting($store, 'shiprocket', $key);
    }

    private function fail(Response $response, string $doing): never
    {
        // The full answer goes to the team's log; the merchant sees what Shiprocket said about their order, in a sentence.
        report(new \RuntimeException("Shiprocket could not $doing: HTTP {$response->status()} ".mb_substr((string) $response->body(), 0, 500)));

        $detail = $response->json('message') ?: collect((array) $response->json('errors'))->flatten()->first();

        throw new ShippingFailed("Shiprocket could not $doing".($detail ? ': '.$detail : '. Please try again.'));
    }
}
