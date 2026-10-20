<?php

namespace App\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\Extensions;

/**
 * Builds the data the commerce sections read (product, listing, cart, order).
 * The storefront uses real values; the editor uses sample values built from
 * the store's own products so the merchant sees their real catalogue while editing.
 */
class ContextBuilder
{
    public function __construct(private SectionDataLoader $loader, private Extensions $extensions) {}

    /** @return array<string, mixed> */
    public function product(Product $product, Store $store): array
    {
        $product->loadMissing(['variants', 'images', 'categories:id,title,slug']);
        $category = $product->categories->first();

        return $this->extensions->extendProduct([
            'id' => $product->id,
            'title' => $product->title,
            'description' => $product->description,
            'vendor' => $product->vendor,
            'options' => $product->options ?? [],
            'images' => $product->images->map(fn ($i) => ['url' => $i->url, 'alt' => $i->alt ?: $product->title])->all(),
            'category' => $category ? ['title' => $category->title, 'href' => '/categories/'.$category->slug] : null,
            'taxIncluded' => (bool) $store->setting('prices_include_tax'),
            // For the promises beside the buy button: free delivery above this order value.
            'freeShippingAt' => app(CartService::class)->freeShippingThreshold(),
            'variants' => $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'title' => $v->title,
                'options' => [$v->option1, $v->option2, $v->option3],
                'sku' => $v->sku,
                'price' => $v->price,
                'compareAt' => $v->compare_at_price,
                'inStock' => $v->isInStock(),
                'available' => $v->track_inventory && ! $v->allow_backorder ? max(0, $v->inventory_quantity) : null,
            ])->all(),
        ], $store->id);
    }

    /**
     * Sample context for every commerce section, for the editor canvas.
     *
     * @return array<string, mixed>
     */
    public function samples(Store $store, ?Product $product = null, ?Category $category = null): array
    {
        $products = $category
            ? $this->loader->cardQuery()->whereHas('categories', fn ($q) => $q->whereKey($category->id))->latest('id')->limit(24)->get()
            : $this->loader->cardQuery()->latest('id')->limit(8)->get();
        $first = $product ?? $products->first();
        $cards = $this->loader->cards($products);

        $placeholder = [
            'id' => 0, 'title' => 'Sample product', 'description' => "Describe your product here.\nCustomers see this on the product page.",
            'vendor' => $store->name, 'options' => [['name' => 'Size', 'values' => ['S', 'M', 'L']]], 'images' => [], 'category' => null,
            'taxIncluded' => (bool) $store->setting('prices_include_tax'),
            'variants' => array_map(fn ($size) => [
                'id' => 0, 'title' => $size, 'options' => [$size, null, null], 'sku' => null, 'price' => 99900, 'compareAt' => 129900, 'inStock' => true, 'available' => null,
            ], ['S', 'M', 'L']),
        ];

        $cards = $cards ?: array_map(fn ($i) => [
            'id' => 0, 'title' => "Sample product $i", 'href' => '#', 'price' => 49900 * $i, 'compareAt' => null, 'image' => null, 'imageAlt' => '', 'excerpt' => null, 'inStock' => true,
        ], [1, 2, 3, 4]);

        $lines = array_map(fn ($c, $i) => [
            'variantId' => $i, 'title' => $c['title'], 'variantTitle' => null, 'image' => $c['image'], 'href' => '#',
            'qty' => 1, 'maxQty' => 5, 'unitPrice' => $c['price'], 'total' => $c['price'],
        ], array_slice($cards, 0, 2), array_keys(array_slice($cards, 0, 2)));

        $subtotal = array_sum(array_column($lines, 'total'));
        $cart = [
            'lines' => $lines, 'count' => count($lines), 'subtotal' => $subtotal, 'discountCode' => null, 'discountTotal' => 0,
            'discountError' => null, 'shippingOptions' => [['id' => 1, 'name' => 'Standard delivery', 'price' => 6000]], 'shippingId' => 1,
            'shippingTotal' => 6000, 'freeShipping' => false, 'codFee' => (int) $store->setting('cod_fee'), 'taxTotal' => 0,
            'taxIncluded' => (bool) $store->setting('prices_include_tax'), 'total' => $subtotal + 6000 + (int) $store->setting('cod_fee'),
        ];

        return [
            'product' => $first ? $this->product($first instanceof Product ? $first : Product::query()->whereKey($first['id'])->first(), $store) : $placeholder,
            'listing' => [
                'title' => $category?->title ?? 'Category name', 'description' => $category ? $category->description : 'A short description of this category.', 'image' => $category?->image_url,
                'products' => $cards, 'total' => count($cards), 'page' => 1, 'lastPage' => 1, 'sort' => 'newest', 'q' => null, 'path' => '#',
            ],
            'cart' => $cart,
            'auth' => ['mode' => 'login', 'next' => null, 'guestCheckout' => true, 'fromCheckout' => false],
            'checkout' => ['accounts' => 'optional', 'guestAllowed' => true, 'customer' => null],
            'account' => [
                'view' => 'overview',
                'customer' => ['name' => 'Asha Rao', 'firstName' => 'Asha', 'lastName' => 'Rao', 'email' => 'asha@example.com', 'phone' => '9876543210', 'verified' => true, 'acceptsMarketing' => false],
                'hiddenOrders' => 0,
                'stats' => ['orders' => 2, 'spent' => $subtotal],
                'orders' => [
                    ['number' => 1002, 'token' => 'sample', 'placedAt' => now()->subDays(2)->toIso8601String(), 'status' => 'open', 'paymentStatus' => 'pending', 'fulfillmentStatus' => 'unfulfilled', 'total' => $cart['total'], 'itemCount' => count($lines), 'images' => array_column($lines, 'image'), 'titles' => array_column($lines, 'title')],
                    ['number' => 1001, 'token' => 'sample', 'placedAt' => now()->subDays(20)->toIso8601String(), 'status' => 'closed', 'paymentStatus' => 'paid', 'fulfillmentStatus' => 'fulfilled', 'total' => $cart['total'], 'itemCount' => 1, 'images' => array_slice(array_column($lines, 'image'), 0, 1), 'titles' => array_slice(array_column($lines, 'title'), 0, 1)],
                ],
                'addresses' => [['id' => 1, 'name' => 'Asha Rao', 'phone' => '9876543210', 'line1' => '12 MG Road', 'line2' => null, 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'isDefault' => true]],
            ],
            'paymentMethods' => [['id' => 'cod', 'label' => 'Cash on delivery', 'fee' => (int) $store->setting('cod_fee')]],
            'payment' => 'cod',
            'states' => config('storefolks.states'),
            'order' => [
                'number' => 1001, 'placedAt' => now()->toIso8601String(), 'status' => 'open', 'paymentStatus' => 'pending',
                'fulfillmentStatus' => 'unfulfilled', 'paymentMethod' => 'cod', 'subtotal' => $subtotal, 'discount' => 0, 'shipping' => 6000,
                'codFee' => $cart['codFee'], 'tax' => 0, 'taxIncluded' => $cart['taxIncluded'], 'total' => $cart['total'], 'email' => null,
                'address' => ['name' => 'Asha Rao', 'lines' => ['12 MG Road', 'Bengaluru, Karnataka 560001'], 'phone' => '9876543210'],
                'items' => array_map(fn ($l) => ['title' => $l['title'], 'variantTitle' => null, 'image' => $l['image'], 'quantity' => 1, 'total' => $l['total']], $lines),
                'tracking' => [],
            ],
        ];
    }
}
