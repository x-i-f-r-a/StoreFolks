<?php

namespace App\Apps\MetaPixel;

use App\Events\CartItemAdded;
use App\Events\Orders\OrderPaid;
use App\Events\Orders\OrderPlaced;
use App\Models\Order;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use App\Support\CurrentStore;

/**
 * Meta Pixel and the Conversions API. The storefront's own script reports what this app lists for each page
 * (see AppContext::tracking); the same purchases, add-to-carts and checkouts also go from our server, with a shared
 * event id so Meta counts each one once. The app ships no script of its own.
 */
class MetaPixelApp implements AppEntry
{
    private const FLASH = 'meta_pixel.add_to_cart';

    public function __construct(private Meta $meta) {}

    public function register(AppContext $app): void
    {
        $app->tracking(fn (string $page, array $context) => $this->page($page, $context));

        $app->listen(CartItemAdded::class, self::class, 'cartItemAdded');
        $app->listen(OrderPlaced::class, self::class, 'orderPlaced');
        $app->listen(OrderPaid::class, self::class, 'orderPaid');
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{provider: string, id: string, events: array<int, array<string, mixed>>}|null
     */
    private function page(string $page, array $context): ?array
    {
        $store = app(CurrentStore::class)->get();
        $pixel = $store ? $this->meta->pixelId($store) : null;

        if (! $store || ! $pixel) {
            return null;
        }

        $request = request();
        $events = [['name' => 'PageView', 'id' => 'pv_'.md5($request->fullUrl())]];

        if ($page === 'product' && isset($context['product']['id']) && $this->meta->flag($store, 'track_view_content')) {
            $p = $context['product'];
            $price = collect($p['variants'] ?? [])->min('price') ?? 0;
            $events[] = ['name' => 'ViewContent', 'id' => 'vc_'.md5($request->fullUrl()), 'data' => ['content_type' => 'product', 'content_ids' => [(string) $p['id']], 'content_name' => $p['title'] ?? '', 'currency' => 'INR', 'value' => round($price / 100, 2)]];
        }

        if ($page === 'checkout' && $this->meta->flag($store, 'track_checkout')) {
            $cart = $context['cart'] ?? [];
            $lines = array_map(fn ($l) => ['id' => $l['productId'] ?? $l['variantId'] ?? 0, 'quantity' => (int) ($l['qty'] ?? 1), 'price' => (int) ($l['unitPrice'] ?? 0)], (array) ($cart['lines'] ?? []));

            if ($lines !== []) {
                // One id per checkout visit, shared by the browser and the server event.
                if (! session()->has('meta_pixel.visitor')) {
                    session()->put('meta_pixel.visitor', bin2hex(random_bytes(8)));
                }

                $id = 'ic_'.md5(session('meta_pixel.visitor').'|'.($cart['total'] ?? 0).'|'.count($lines));
                $data = $this->meta->commerceData($lines, (int) ($cart['total'] ?? 0));
                $events[] = ['name' => 'InitiateCheckout', 'id' => $id, 'data' => $data];

                if (! session()->has("meta_pixel.sent.$id")) {
                    session()->put("meta_pixel.sent.$id", true);
                    $this->meta->send($store, ['name' => 'InitiateCheckout', 'id' => $id, 'data' => $data, 'user' => $this->meta->userData(null, $request), 'url' => $request->fullUrl()]);
                }
            }
        }

        if ($page === 'order_status' && ($token = $context['order']['token'] ?? null) && $this->meta->flag($store, 'track_purchase')) {
            $order = Order::query()->where('public_token', $token)->first();

            if ($order && $this->purchaseCounts($order)) {
                $events[] = ['name' => 'Purchase', 'id' => $this->purchaseId($order), 'data' => $this->meta->commerceData($this->meta->orderLines($order), (int) $order->total, (string) $order->number)];
            }
        }

        if ($add = session()->pull(self::FLASH)) {
            $events[] = ['name' => 'AddToCart', 'id' => $add['id'], 'data' => $add['data']];
        }

        return ['provider' => 'meta', 'id' => $pixel, 'events' => $events];
    }

    public function cartItemAdded(CartItemAdded $e): void
    {
        $store = app(CurrentStore::class)->get();

        if (! $store || ! $this->meta->pixelId($store) || ! $this->meta->flag($store, 'track_add_to_cart')) {
            return;
        }

        $id = 'atc_'.bin2hex(random_bytes(8));
        $data = $this->meta->commerceData([['id' => $e->productId, 'quantity' => $e->quantity, 'price' => $e->price]], $e->price * $e->quantity) + ['content_name' => $e->title];

        // The next page the shopper sees reports it too, with the same id.
        session()->flash(self::FLASH, ['id' => $id, 'data' => $data]);
        $this->meta->send($store, ['name' => 'AddToCart', 'id' => $id, 'data' => $data, 'user' => $this->meta->userData(null, request()), 'url' => request()->headers->get('referer')]);
    }

    /** A cash-on-delivery order is a sale the moment it is placed; an online one counts when it is paid. */
    public function orderPlaced(OrderPlaced $e): void
    {
        if ($e->order->source === 'online_store' && $this->purchaseCounts($e->order)) {
            $this->purchase($e->order, request());
        }
    }

    public function orderPaid(OrderPaid $e): void
    {
        // Cash collected at the door is the same sale already reported at placement.
        if ($e->order->source === 'online_store' && $e->order->payment_method !== 'cod') {
            $this->purchase($e->order, request());
        }
    }

    private function purchaseCounts(Order $order): bool
    {
        return $order->payment_method === 'cod' || $order->payment_status === 'paid';
    }

    private function purchaseId(Order $order): string
    {
        return 'purchase_'.$order->id;
    }

    private function purchase(Order $order, \Illuminate\Http\Request $request): void
    {
        $store = $order->store;

        if (! $store || ! $this->meta->pixelId($store) || ! $this->meta->flag($store, 'track_purchase')) {
            return;
        }

        $this->meta->send($store, [
            'name' => 'Purchase',
            'id' => $this->purchaseId($order),
            'data' => $this->meta->commerceData($this->meta->orderLines($order), (int) $order->total, (string) $order->number),
            'user' => $this->meta->userData($order, $request),
            'url' => $request->headers->get('referer') ?: null,
        ]);
    }
}
