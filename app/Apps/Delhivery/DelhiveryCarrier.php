<?php

namespace App\Apps\Delhivery;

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
use Illuminate\Support\Facades\Http;

/**
 * Delhivery with the merchant's own API token: create the shipment against their registered pickup location,
 * get the waybill and the packing slip, and read tracking. Delhivery assigns the waybill itself at creation.
 */
class DelhiveryCarrier implements ShippingCarrier
{
    public function __construct(private AppInstaller $settings) {}

    public function ready(Store $store): bool
    {
        return filled($this->get($store, 'api_token')) && filled($this->get($store, 'pickup_location'));
    }

    public function book(Order $order, Store $store, Parcel $parcel, int $sequence): Booking
    {
        $a = $order->shipping_address ?? [];
        $cod = $order->payment_method === 'cod';

        $payload = [
            'shipments' => [array_filter([
                'name' => $a['name'] ?? 'Customer',
                'add' => trim(($a['line1'] ?? '').' '.($a['line2'] ?? '')),
                'pin' => $a['pincode'] ?? '',
                'city' => $a['city'] ?? '',
                'state' => $a['state'] ?? '',
                'country' => 'India',
                'phone' => $order->phone ?? ($a['phone'] ?? ''),
                'order' => $sequence > 1 ? "{$order->number}-$sequence" : (string) $order->number,
                'payment_mode' => $cod ? 'COD' : 'Prepaid',
                'cod_amount' => $cod ? round($order->total / 100, 2) : 0,
                'total_amount' => round($parcel->value() / 100, 2),
                'products_desc' => mb_substr(implode(', ', array_column($parcel->lines, 'title')), 0, 200),
                'quantity' => $parcel->units(),
                'weight' => $parcel->weightGrams,
                'shipment_length' => $parcel->box['length'],
                'shipment_width' => $parcel->box['breadth'],
                'shipment_height' => $parcel->box['height'],
            ], fn ($v) => $v !== '' && $v !== null)],
            'pickup_location' => ['name' => (string) $this->get($store, 'pickup_location')],
        ];

        $created = $this->http($store)->asForm()->post($this->base($store).'/api/cmu/create.json', ['format' => 'json', 'data' => json_encode($payload)]);

        if (! $created->successful()) {
            $this->fail($created, 'create the shipment');
        }

        $package = $created->json('packages.0') ?? [];
        $awb = $package['waybill'] ?? null;

        if (! $awb || ($package['status'] ?? 'Success') === 'Fail') {
            $reason = collect((array) ($package['remarks'] ?? []))->flatten()->filter()->implode(' ') ?: ($created->json('rmk') ?: 'Check the pickup location name and the customer address.');

            throw new ShippingFailed('Delhivery did not accept the shipment. '.$reason);
        }

        return new Booking(
            company: 'Delhivery',
            awb: (string) $awb,
            trackingUrl: 'https://www.delhivery.com/track-v2/package/'.$awb,
            labelUrl: $this->labelUrl((string) $awb),
            reference: (string) ($package['refnum'] ?? $awb),
        );
    }

    public function track(Fulfillment $fulfillment, Store $store): TrackingStatus
    {
        $response = $this->http($store)->get($this->base($store).'/api/v1/packages/json/', ['waybill' => $fulfillment->tracking_number]);

        if (! $response->successful()) {
            $this->fail($response, 'check tracking');
        }

        $status = $response->json('ShipmentData.0.Shipment.Status') ?? [];
        $text = (string) ($status['Status'] ?? '');
        $type = strtoupper((string) ($status['StatusType'] ?? ''));
        $lower = strtolower($text);

        // Delhivery's StatusType: UD undelivered/in transit, DL delivered, RT returning, PP pending pickup. Unknown stays "in transit".
        $state = match (true) {
            $type === 'DL' || str_contains($lower, 'delivered') && ! str_contains($lower, 'undelivered') => 'delivered',
            $type === 'RT' || str_contains($lower, 'rto') || str_contains($lower, 'return') => 'returned',
            str_contains($lower, 'out for delivery') || str_contains($lower, 'dispatched') => 'out_for_delivery',
            $type === 'PP' || $lower === '' || str_contains($lower, 'manifest') || str_contains($lower, 'pickup') => 'booked',
            default => 'in_transit',
        };

        return new TrackingStatus($state, $text !== '' ? $text : null);
    }

    /** Delhivery returns the packing slip only to the account's token, so the merchant is given the file through the dashboard. */
    private function labelUrl(string $awb): string
    {
        return '/shipping/delhivery/label/'.rawurlencode($awb);
    }

    private function http(Store $store): PendingRequest
    {
        return Http::withHeaders(['Authorization' => 'Token '.$this->get($store, 'api_token'), 'Accept' => 'application/json'])->timeout(25);
    }

    private function base(Store $store): string
    {
        return $this->get($store, 'mode') === 'live' ? 'https://track.delhivery.com' : 'https://staging-express.delhivery.com';
    }

    private function get(Store $store, string $key): mixed
    {
        return $this->settings->setting($store, 'delhivery', $key);
    }

    private function fail(Response $response, string $doing): never
    {
        report(new \RuntimeException("Delhivery could not $doing: HTTP {$response->status()} ".mb_substr((string) $response->body(), 0, 500)));

        throw new ShippingFailed(in_array($response->status(), [401, 403], true)
            ? 'Delhivery rejected the saved API token. Check it in Apps, Delhivery.'
            : "Delhivery could not $doing. Please try again.");
    }
}
