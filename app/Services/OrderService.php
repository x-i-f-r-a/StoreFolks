<?php

namespace App\Services;

use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderFulfilled;
use App\Events\Orders\OrderPaid;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderRefunded;
use App\Models\Customer;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Models\User;
use App\Payments\PaymentFailed;
use App\Payments\PaymentFlow;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * All order lifecycle rules live here so the admin, the future storefront
 * checkout and apps share one implementation. Money is integer paise.
 */
class OrderService
{
    public function __construct(
        private InventoryService $inventory,
        private DiscountService $discounts,
        private OrderPricing $pricing,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Store $store, array $data, ?User $actor = null, string $source = 'admin'): Order
    {
        app(CurrentStore::class)->set($store);

        return DB::transaction(function () use ($store, $data, $actor, $source) {
            $customer = $this->resolveCustomer($data);
            $variants = ProductVariant::query()
                ->with(['product.images'])
                ->whereIn('id', collect($data['items'])->pluck('variant_id'))
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0;

            foreach ($data['items'] as $i => $item) {
                $variant = $variants->get($item['variant_id']);
                $qty = (int) $item['quantity'];

                if (! $variant || $qty < 1) {
                    throw ValidationException::withMessages(["items.$i.variant_id" => 'This product is no longer available.']);
                }

                if (! $variant->isInStock($qty)) {
                    throw ValidationException::withMessages([
                        "items.$i.quantity" => "Only {$variant->inventory_quantity} of {$variant->product->title} in stock.",
                    ]);
                }

                $subtotal += $variant->price * $qty;
                $lines[] = compact('variant', 'qty');
            }

            $discount = null;

            if (filled($data['discount_code'] ?? null)) {
                $discount = $this->discounts->resolve($data['discount_code'], $subtotal, $customer);
            }

            $discountedSubtotal = $subtotal - ($discount ? $this->discounts->amountFor($discount, $subtotal) : 0);
            [$shippingTotal, $shippingMethod] = $this->shipping($store, $data, $discountedSubtotal, false);

            $address = $data['shipping_address'] ?? null;
            $paymentMethod = $data['payment_method'] ?? 'cod';

            $price = $this->pricing->calculate($store, $lines, $discount, $shippingTotal, $shippingMethod, $paymentMethod, $address);

            $order = Order::create([
                'number' => (Order::query()->max('number') ?? 1000) + 1,
                'public_token' => Str::random(32),
                'customer_id' => $customer?->id,
                'email' => $data['email'] ?? $customer?->email,
                'phone' => $data['phone'] ?? $customer?->phone,
                'payment_method' => $paymentMethod,
                'source' => $source,
                'currency' => $store->currency ?: 'INR',
                'prices_include_tax' => $price['prices_include_tax'],
                'is_interstate' => $price['is_interstate'],
                'subtotal' => $price['subtotal'],
                'discount_total' => $price['discount_total'],
                'shipping_total' => $price['shipping_total'],
                'cod_fee' => $price['cod_fee'],
                'tax_total' => $price['tax_total'],
                'total' => $price['total'],
                'discount_code' => $discount?->code,
                'shipping_method' => $price['shipping_method'],
                'shipping_address' => $address,
                'billing_address' => $data['billing_address'] ?? $address,
                'notes' => $data['notes'] ?? null,
                'tags' => $data['tags'] ?? null,
                'placed_at' => now(),
            ]);

            $order->update(['invoice_number' => $store->setting('invoice_prefix').$order->number]);

            foreach ($price['lines'] as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];

                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'variant_id' => $variant->id,
                    'title' => $variant->product->title,
                    'variant_title' => $variant->title === 'Default Title' ? null : $variant->title,
                    'sku' => $variant->sku,
                    'hsn_code' => $variant->product->hsn_code,
                    'image_path' => $variant->product->images->first()?->path,
                    'quantity' => $line['qty'],
                    'price' => $variant->price,
                    'discount' => $line['discount'],
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax'],
                    'total' => $line['total'],
                ]);

                if ($variant->track_inventory) {
                    $this->inventory->adjust($variant, -$line['qty'], 'sale', "Order #{$order->number}", $actor, $order->id);
                }
            }

            $discount?->increment('used_count');
            $this->event($order, 'created', 'Order placed'.($source === 'admin' ? ' manually.' : '.'), $actor);

            if (! empty($data['mark_paid'])) {
                $this->markPaid($order, $actor);
            }

            $this->refreshCustomerStats($customer);

            // Online orders always get a confirmation; for orders typed in by the merchant it is their choice.
            OrderPlaced::dispatch($order, $source !== 'admin' || ! empty($data['notify_customer']));

            return $order->refresh();
        });
    }

    public function markPaid(Order $order, ?User $actor = null): Order
    {
        if ($order->payment_status === 'paid' || $order->isCancelled()) {
            return $order;
        }

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
        OrderPaid::dispatch($order);
        $this->event($order, 'payment', 'Payment of '.$this->inr($order->total).' marked as received ('.strtoupper($order->payment_method).').', $actor);
        $this->syncClosed($order);

        return $order;
    }

    /**
     * @param  array<int, array{order_item_id: int, quantity: int}>  $lines
     * @param  array{tracking_company?: ?string, tracking_number?: ?string, tracking_url?: ?string}  $tracking
     */
    public function fulfill(Order $order, array $lines, array $tracking = [], ?User $actor = null, bool $notifyCustomer = true): Fulfillment
    {
        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['items' => 'A cancelled order cannot be fulfilled.']);
        }

        return DB::transaction(function () use ($order, $lines, $tracking, $actor, $notifyCustomer) {
            $items = $order->items()->get()->keyBy('id');
            $shipped = [];

            foreach ($lines as $i => $line) {
                /** @var OrderItem|null $item */
                $item = $items->get($line['order_item_id']);
                $qty = (int) $line['quantity'];

                if (! $item || $qty < 1 || $qty > $item->unfulfilled_quantity) {
                    throw ValidationException::withMessages(["items.$i.quantity" => 'Invalid quantity to fulfil.']);
                }

                $item->increment('fulfilled_quantity', $qty);
                $shipped[] = ['order_item_id' => $item->id, 'quantity' => $qty];
            }

            if ($shipped === []) {
                throw ValidationException::withMessages(['items' => 'Select at least one item to fulfil.']);
            }

            $fulfillment = $order->fulfillments()->create([
                ...$tracking,
                'items' => $shipped,
                'shipped_at' => now(),
            ]);

            $remaining = $order->items()->get()->sum(fn (OrderItem $i) => $i->unfulfilled_quantity);
            $order->update(['fulfillment_status' => $remaining === 0 ? 'fulfilled' : 'partial']);

            $count = array_sum(array_column($shipped, 'quantity'));
            $this->event($order, 'fulfillment', "Fulfilled $count item(s)".(filled($tracking['tracking_number'] ?? null) ? ' · tracking '.$tracking['tracking_number'] : '').'.', $actor);
            $this->syncClosed($order);
            OrderFulfilled::dispatch($order, $fulfillment, $notifyCustomer);

            return $fulfillment;
        });
    }

    public function cancel(Order $order, ?string $reason = null, bool $restock = true, ?User $actor = null, bool $notifyCustomer = true): Order
    {
        if ($order->isCancelled()) {
            return $order;
        }

        if ($order->fulfillment_status !== 'unfulfilled') {
            throw ValidationException::withMessages(['status' => 'Orders that have shipped cannot be cancelled. Issue a refund instead.']);
        }

        return DB::transaction(function () use ($order, $reason, $restock, $actor, $notifyCustomer) {
            if ($restock) {
                foreach ($order->items()->with('variant')->get() as $item) {
                    $remaining = $item->quantity - $item->refunded_quantity;

                    if ($item->variant?->track_inventory && $remaining > 0) {
                        $this->inventory->adjust($item->variant, $remaining, 'restock', "Cancelled order #{$order->number}", $actor, $order->id);
                    }
                }
            }

            $refundable = $order->total - $order->refunded_total;

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'payment_status' => $order->payment_status === 'paid' ? 'refunded' : $order->payment_status,
                'refunded_total' => $order->payment_status === 'paid' ? $order->total : $order->refunded_total,
            ]);

            if ($order->wasChanged('payment_status') && $refundable > 0) {
                $order->refunds()->create(['amount' => $refundable, 'reason' => 'Order cancelled', 'restock' => $restock, 'user_id' => $actor?->id]);
            }

            $this->event($order, 'cancelled', 'Order cancelled'.($reason ? ": $reason" : '.'), $actor);
            $this->refreshCustomerStats($order->customer);
            OrderCancelled::dispatch($order, $notifyCustomer);

            return $order;
        });
    }

    /**
     * Record a refund. This only records it: the money is returned through the
     * merchant's own payment account.
     *
     * @param  array<int, array{order_item_id: int, quantity: int}>  $lines
     */
    public function refund(Order $order, int $amount, array $lines = [], bool $restock = false, ?string $reason = null, ?User $actor = null, bool $notifyCustomer = true): Refund
    {
        $maxRefundable = $order->total - $order->refunded_total;

        if ($order->payment_status === 'pending' || $amount < 1 || $amount > $maxRefundable) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount up to '.$this->inr($maxRefundable).' on a paid order.']);
        }

        // Online payments: the provider returns the money first; nothing is recorded if it refuses.
        try {
            $gatewayRefund = app(PaymentFlow::class)->refund($order, $order->store, $amount);
        } catch (PaymentFailed $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return DB::transaction(function () use ($order, $amount, $lines, $restock, $reason, $actor, $notifyCustomer, $gatewayRefund) {
            $items = $order->items()->with('variant')->get()->keyBy('id');
            $recorded = [];

            foreach ($lines as $i => $line) {
                $item = $items->get($line['order_item_id']);
                $qty = (int) $line['quantity'];

                if (! $item || $qty < 1 || $qty > $item->quantity - $item->refunded_quantity) {
                    throw ValidationException::withMessages(["items.$i.quantity" => 'Invalid quantity to refund.']);
                }

                $item->increment('refunded_quantity', $qty);

                if ($restock && $item->variant?->track_inventory) {
                    $this->inventory->adjust($item->variant, $qty, 'return', "Refund on order #{$order->number}", $actor, $order->id);
                }

                $recorded[] = ['order_item_id' => $item->id, 'quantity' => $qty];
            }

            $refund = $order->refunds()->create([
                'amount' => $amount,
                'reason' => $reason,
                'restock' => $restock,
                'items' => $recorded,
                'user_id' => $actor?->id,
            ]);

            $refundedTotal = $order->refunded_total + $amount;
            $order->update([
                'refunded_total' => $refundedTotal,
                'payment_status' => $refundedTotal >= $order->total ? 'refunded' : 'partially_refunded',
            ]);

            $this->event($order, 'refund', 'Refund of '.$this->inr($amount).($gatewayRefund ? " sent back to the customer (ref $gatewayRefund)" : ' recorded').($reason ? ": $reason" : '.'), $actor);
            $this->refreshCustomerStats($order->customer);
            OrderRefunded::dispatch($order, $refund, $notifyCustomer);

            return $refund;
        });
    }

    public function addNote(Order $order, string $note, ?User $actor = null): void
    {
        $this->event($order, 'note', $note, $actor);
    }

    public function event(Order $order, string $type, string $message, ?User $actor = null): void
    {
        $order->events()->create(['type' => $type, 'message' => $message, 'user_id' => $actor?->id]);
    }

    public function refreshCustomerStats(?Customer $customer): void
    {
        if (! $customer) {
            return;
        }

        $valid = $customer->orders()->where('status', '!=', 'cancelled');

        $customer->update([
            'orders_count' => (clone $valid)->count(),
            'total_spent' => (int) ((clone $valid)->sum('total') - (clone $valid)->sum('refunded_total')),
            'last_order_at' => (clone $valid)->max('placed_at'),
        ]);
    }

    private function syncClosed(Order $order): void
    {
        if ($order->status === 'cancelled') {
            return;
        }

        $order->update(['status' => $order->fulfillment_status === 'fulfilled' && $order->payment_status !== 'pending' ? 'closed' : 'open']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data): ?Customer
    {
        if (! empty($data['customer_id'])) {
            return Customer::query()->findOrFail($data['customer_id']);
        }

        $new = $data['customer'] ?? null;

        if (! $new || blank($new['first_name'] ?? null)) {
            return null;
        }

        if (filled($new['email'] ?? null) && ($existing = Customer::query()->where('email', $new['email'])->first())) {
            return $existing;
        }

        return Customer::create([
            'first_name' => $new['first_name'],
            'last_name' => $new['last_name'] ?? null,
            'email' => $new['email'] ?? null,
            'phone' => $new['phone'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: string|null}
     */
    private function shipping(Store $store, array $data, int $discountedSubtotal, bool $free): array
    {
        if ($free) {
            return [0, 'Free shipping'];
        }

        if (! empty($data['shipping_rate_id'])) {
            $rate = ShippingRate::query()->findOrFail($data['shipping_rate_id']);

            return [$rate->appliesTo($discountedSubtotal) ? $rate->price : 0, $rate->name];
        }

        if (isset($data['shipping_amount'])) {
            return [max(0, (int) $data['shipping_amount']), $data['shipping_method'] ?? 'Custom'];
        }

        return [0, null];
    }

    private function inr(int $paise): string
    {
        return '₹'.number_format($paise / 100, 2);
    }
}
