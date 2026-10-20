<?php

namespace App\Shipping;

use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Ships an order through a courier app: book first, then record the fulfilment with the courier's tracking. */
class ShippingFlow
{
    /** A shipment still on its way is checked this often; one that has not finished after this many days is left alone. */
    public const GIVE_UP_DAYS = 45;

    public function __construct(private ShippingRegistry $registry, private OrderService $orders, private AppInstaller $settings) {}

    /**
     * @param  array<int, array{order_item_id: int, quantity: int}>  $lines
     *
     * @throws ValidationException
     */
    public function ship(Order $order, Store $store, array $lines, string $carrierId, ?User $actor = null, bool $notify = true): Fulfillment
    {
        $carrier = $this->registry->find($carrierId, $store);

        if (! $carrier || ! $carrier->ready($store)) {
            throw ValidationException::withMessages(['carrier' => 'That courier is not set up. Check its settings in Apps.']);
        }

        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['items' => 'A cancelled order cannot be shipped.']);
        }

        $parcel = $this->parcel($order, $store, $lines, $carrierId);

        try {
            $booking = $carrier->book($order, $store, $parcel, $order->fulfillments()->count() + 1);
        } catch (ShippingFailed $e) {
            throw ValidationException::withMessages(['carrier' => $e->getMessage()]);
        }

        // The courier has the shipment now, so recording it must not fail half-way: an error here is reported loudly.
        return $this->orders->fulfill($order, $lines, [
            'tracking_company' => $booking->company,
            'tracking_number' => $booking->awb,
            'tracking_url' => $booking->trackingUrl,
            'carrier' => $carrierId,
            'shipment_ref' => $booking->reference,
            'label_url' => $booking->labelUrl,
            'delivery_status' => 'booked',
        ], $actor, $notify);
    }

    /** @param array<int, array{order_item_id: int, quantity: int}> $lines */
    private function parcel(Order $order, Store $store, array $lines, string $carrierId): Parcel
    {
        $app = (string) $this->registry->appOf($carrierId);
        $setting = fn (string $key, int $default) => max(1, (int) $this->settings->setting($store, $app, $key, $default));
        $items = $order->items()->with('variant:id,weight_grams')->get()->keyBy('id');
        $defaultWeight = $setting('default_weight_grams', 500);
        $out = [];
        $weight = 0;

        foreach ($lines as $line) {
            /** @var OrderItem|null $item */
            $item = $items->get($line['order_item_id']);

            if (! $item) {
                continue;
            }

            $qty = (int) $line['quantity'];
            $out[] = ['title' => $item->title.($item->variant_title ? " ({$item->variant_title})" : ''), 'sku' => $item->sku, 'quantity' => $qty, 'price' => (int) $item->price];
            $weight += ($item->variant?->weight_grams ?: $defaultWeight) * $qty;
        }

        return new Parcel($out, max(50, $weight), ['length' => $setting('length_cm', 20), 'breadth' => $setting('breadth_cm', 15), 'height' => $setting('height_cm', 10)]);
    }

    /**
     * Ask each courier where its open shipments are and update them. Run every couple of hours. Returns how many changed.
     * A courier that fails is skipped for this round; the rest carry on.
     */
    public function sync(): int
    {
        $changed = 0;

        Fulfillment::query()->whereNotNull('carrier')->whereNotIn('delivery_status', ['delivered', 'returned'])
            ->where('shipped_at', '>', now()->subDays(self::GIVE_UP_DAYS))
            ->where(fn ($q) => $q->whereNull('tracked_at')->orWhere('tracked_at', '<', now()->subMinutes(100)))
            ->with('order')->limit(300)->get()->each(function (Fulfillment $f) use (&$changed) {
                $store = Store::query()->find($f->order?->store_id);
                $carrier = $store ? $this->registry->find((string) $f->carrier, $store) : null;

                if (! $store || ! $carrier || ! $carrier->ready($store)) {
                    return;
                }

                app(CurrentStore::class)->set($store);

                try {
                    $status = $carrier->track($f, $store);
                } catch (ShippingFailed $e) {
                    $f->update(['tracked_at' => now()]);

                    return;
                }

                $moved = $status->state !== $f->delivery_status;
                $f->update(['delivery_status' => $status->state, 'delivery_note' => $status->note ? mb_substr($status->note, 0, 250) : null, 'tracked_at' => now(), 'delivered_at' => $status->state === 'delivered' ? ($f->delivered_at ?? now()) : $f->delivered_at]);

                if ($moved && $status->isFinal()) {
                    $this->orders->event($f->order, 'fulfillment', $status->state === 'delivered' ? "Delivered ({$f->tracking_number})." : "Returned to sender ({$f->tracking_number}).");
                    $this->settleCod($f->order, $status);
                }

                $changed += $moved ? 1 : 0;
            });

        app(CurrentStore::class)->set(null);

        return $changed;
    }

    /** A delivered cash-on-delivery order has been paid by the customer at the door. */
    private function settleCod(Order $order, TrackingStatus $status): void
    {
        if ($status->state === 'delivered' && $order->payment_method === 'cod' && $order->payment_status === 'pending') {
            $this->orders->markPaid($order);
        }
    }
}
