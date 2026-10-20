<?php

namespace App\Storefront;

use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Services\DiscountService;
use App\Services\OrderPricing;
use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

/**
 * The shopper's cart, kept in their session (no account needed). Quantities
 * are always re-checked against live stock; prices always come from the
 * database, never from the browser.
 */
class CartService
{
    private const ITEMS = 'cart.items';

    private const DISCOUNT = 'cart.discount';

    private const MAX_LINE_QTY = 20;

    public function __construct(
        private Session $session,
        private OrderPricing $pricing,
        private DiscountService $discounts,
        private CartTracker $tracker,
    ) {}

    public function count(): int
    {
        return array_sum($this->session->get(self::ITEMS, []));
    }

    public function add(int $variantId, int $quantity): void
    {
        $variant = $this->variant($variantId);
        $current = (int) ($this->session->get(self::ITEMS, [])[$variantId] ?? 0);

        $this->put($variant, $current + max(1, $quantity));
    }

    public function set(int $variantId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($variantId);

            return;
        }

        $this->put($this->variant($variantId), $quantity);
    }

    public function remove(int $variantId): void
    {
        $items = $this->session->get(self::ITEMS, []);
        unset($items[$variantId]);
        $this->session->put(self::ITEMS, $items);
        $this->tracker->sync($this->lines());
    }

    public function clear(): void
    {
        $this->session->forget([self::ITEMS, self::DISCOUNT]);
    }

    public function applyDiscount(string $code): void
    {
        $lines = $this->lines();
        $subtotal = array_sum(array_map(fn ($l) => $l['variant']->price * $l['qty'], $lines));

        // Throws a friendly ValidationException when the code cannot be used.
        $discount = $this->discounts->resolve($code, $subtotal);

        $this->session->put(self::DISCOUNT, $discount->code);
    }

    public function removeDiscount(): void
    {
        $this->session->forget(self::DISCOUNT);
    }

    /**
     * Live cart lines. Anything no longer sellable is dropped and quantities
     * are trimmed to available stock.
     *
     * @return array<int, array{variant: ProductVariant, qty: int}>
     */
    public function lines(): array
    {
        $stored = $this->session->get(self::ITEMS, []);

        if ($stored === []) {
            return [];
        }

        $variants = ProductVariant::query()
            ->with(['product.featuredImage'])
            ->whereIn('id', array_keys($stored))
            ->whereHas('product', fn ($q) => $q->where('status', 'active'))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($stored as $id => $qty) {
            $variant = $variants->get($id);

            if (! $variant) {
                continue;
            }

            $qty = min((int) $qty, $this->maxQuantity($variant));

            if ($qty > 0) {
                $lines[] = ['variant' => $variant, 'qty' => $qty];
            }
        }

        $this->session->put(self::ITEMS, collect($lines)->mapWithKeys(fn ($l) => [$l['variant']->id => $l['qty']])->all());

        return $lines;
    }

    /**
     * Price the cart as an order would be priced right now.
     *
     * @return array<string, mixed>
     */
    public function quote(Store $store, ?int $shippingRateId = null, string $paymentMethod = 'cod', ?string $state = null, bool $delivery = true): array
    {
        $lines = $this->lines();
        $subtotal = array_sum(array_map(fn ($l) => $l['variant']->price * $l['qty'], $lines));

        $discount = null;
        $discountError = null;

        if ($code = $this->session->get(self::DISCOUNT)) {
            try {
                $discount = $this->discounts->resolve($code, $subtotal);
            } catch (ValidationException $e) {
                $discountError = $e->errors()['discount_code'][0] ?? 'This code can no longer be used.';
                $this->session->forget(self::DISCOUNT);
            }
        }

        $afterDiscount = $subtotal - ($discount ? $this->discounts->amountFor($discount, $subtotal) : 0);
        // Nothing to ship (takeaway, dine-in): no shipping options and no shipping charge.
        $rates = $delivery ? $this->pricing->ratesFor($afterDiscount) : [];
        $rate = collect($rates)->firstWhere('id', $shippingRateId) ?? ($rates[0] ?? null);

        $price = $this->pricing->calculate(
            $store, $lines, $discount, $rate?->price ?? 0, $rate?->name, $paymentMethod, $state ? ['state' => $state] : null,
        );

        return [
            'lines' => array_map(fn (array $l) => [
                'variantId' => $l['variant']->id,
                'productId' => $l['variant']->product_id,
                'title' => $l['variant']->product->title,
                'variantTitle' => $l['variant']->title === 'Default Title' ? null : $l['variant']->title,
                'image' => $l['variant']->product->featuredImage?->url,
                'href' => '/products/'.$l['variant']->product->slug,
                'qty' => $l['qty'],
                'maxQty' => $this->maxQuantity($l['variant']),
                'unitPrice' => $l['variant']->price,
                'total' => $l['total'],
            ], $price['lines']),
            'count' => array_sum(array_column($lines, 'qty')),
            'subtotal' => $price['subtotal'],
            'discountCode' => $discount?->code,
            'discountTotal' => $price['discount_total'],
            'discountError' => $discountError,
            'shippingOptions' => array_map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'price' => $r->price], $rates),
            'shippingId' => $rate?->id,
            'shippingTotal' => $price['shipping_total'],
            'freeShipping' => $discount?->type === 'free_shipping',
            // The order value above which a zero-price shipping rate applies, for "spend X more" nudges.
            'freeShippingAt' => $this->freeShippingThreshold(),
            'codFee' => $price['cod_fee'],
            'taxTotal' => $price['tax_total'],
            'taxIncluded' => $price['prices_include_tax'],
            'total' => $price['total'],
        ];
    }

    private function variant(int $id): ProductVariant
    {
        $variant = ProductVariant::query()->with('product')->find($id);

        if (! $variant || $variant->product?->status !== 'active') {
            throw ValidationException::withMessages(['cart' => 'This product is no longer available.']);
        }

        return $variant;
    }

    private function put(ProductVariant $variant, int $wanted): void
    {
        $max = $this->maxQuantity($variant);

        if ($max < 1) {
            throw ValidationException::withMessages(['cart' => 'Sorry, this item is sold out.']);
        }

        $items = $this->session->get(self::ITEMS, []);
        $items[$variant->id] = min($wanted, $max);
        $this->session->put(self::ITEMS, $items);
        $this->tracker->sync($this->lines());

        if ($wanted > $max) {
            throw ValidationException::withMessages(['cart' => "Only {$max} available. We added the maximum to your cart."]);
        }
    }

    private function maxQuantity(ProductVariant $variant): int
    {
        if (! $variant->track_inventory || $variant->allow_backorder) {
            return self::MAX_LINE_QTY;
        }

        return max(0, min(self::MAX_LINE_QTY, $variant->inventory_quantity));
    }

    /** The order value above which a free shipping rate applies, or null when there is none. */
    public function freeShippingThreshold(): ?int
    {
        return ShippingRate::query()
            ->where('is_active', true)->where('price', 0)->whereNotNull('min_subtotal')
            ->min('min_subtotal');
    }
}
