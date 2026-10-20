<?php

namespace App\Storefront;

use App\Models\Cart;
use App\Models\Order;
use App\Support\CurrentStore;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/**
 * Keeps the store's record of each shopper's cart (the carts table) in step with their session cart, so the
 * merchant can see abandoned checkouts and cart figures. Never decides anything about the cart itself.
 */
class CartTracker
{
    private const TOKEN = 'cart.token';

    public function __construct(private Session $session, private CurrentStore $current) {}

    /**
     * Record what is in the cart now. An empty cart has nothing to follow up on, so its record is dropped.
     *
     * @param  array<int, array{variant: \App\Models\ProductVariant, qty: int}>  $lines
     */
    public function sync(array $lines): void
    {
        if (! $this->current->id()) {
            return;
        }

        if ($lines === []) {
            if ($token = $this->session->get(self::TOKEN)) {
                Cart::query()->where('token', $token)->whereNull('converted_order_id')->delete();
            }

            return;
        }

        $items = array_map(fn ($l) => [
            'variant_id' => $l['variant']->id, 'product_id' => $l['variant']->product_id,
            'title' => (string) $l['variant']->product?->title,
            'variant' => $l['variant']->title === 'Default Title' ? null : $l['variant']->title,
            'image' => $l['variant']->product?->featuredImage?->url,
            'qty' => $l['qty'], 'price' => (int) $l['variant']->price,
        ], $lines);

        $cart = Cart::query()->firstOrNew(['token' => $this->token()]);
        $cart->fill([
            'items' => $items,
            'item_count' => array_sum(array_column($items, 'qty')),
            'subtotal' => array_sum(array_map(fn ($i) => $i['price'] * $i['qty'], $items)),
            'last_activity_at' => now(),
        ]);
        $cart->save();
    }

    /** The shopper reached checkout, and may have said who they are. Only what they gave is stored. */
    public function contact(?string $name = null, ?string $email = null, ?string $phone = null, ?int $customerId = null): void
    {
        if (! $this->current->id() || ! ($token = $this->session->get(self::TOKEN))) {
            return;
        }

        $cart = Cart::query()->where('token', $token)->whereNull('converted_order_id')->first();

        if (! $cart) {
            return;
        }

        $cart->forceFill(array_filter([
            'name' => $name, 'email' => $email ? Str::lower($email) : null, 'phone' => $phone, 'customer_id' => $customerId,
        ], fn ($v) => filled($v)) + ['checkout_started_at' => $cart->checkout_started_at ?? now(), 'last_activity_at' => now()])->save();
    }

    /** The cart became an order: keep the record for the figures, and start a fresh one next time. */
    public function converted(Order $order): void
    {
        if ($token = $this->session->pull(self::TOKEN)) {
            Cart::query()->where('token', $token)->whereNull('converted_order_id')
                ->update(['converted_order_id' => $order->id, 'last_activity_at' => now()]);
        }
    }

    /** A shopper following a recovery link carries on with the same record, so a later order counts as recovered. */
    public function resume(Cart $cart): void
    {
        $this->session->put(self::TOKEN, $cart->token);
        $cart->forceFill(['recovered_at' => now()])->save();
    }

    private function token(): string
    {
        return $this->session->get(self::TOKEN) ?? tap(Str::random(40), fn ($t) => $this->session->put(self::TOKEN, $t));
    }
}
