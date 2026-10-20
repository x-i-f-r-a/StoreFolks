<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Storefront\PageSchema;
use App\Storefront\StarterContent;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;
use Illuminate\Validation\ValidationException;

const HOST = 'http://acme.shops.test';

function shop(array $attributes = []): Store
{
    $store = Store::factory()->create(array_merge(['slug' => 'acme', 'name' => 'Acme Threads', 'state' => 'Karnataka'], $attributes));
    app(StorefrontProvisioner::class)->ensure($store);

    return $store;
}

function addToCart($test, int $variantId, int $qty = 1)
{
    return $test->post(HOST.'/cart/add', ['variant_id' => $variantId, 'quantity' => $qty]);
}

function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'asha@example.com',
        'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001',
        'payment_method' => 'cod',
    ], $overrides);
}

test('a product page shows options, variants and stock', function () {
    $store = shop();
    $product = makeProduct($store, ['title' => 'Linen Kurta', 'slug' => 'linen-kurta', 'options' => [['name' => 'Size', 'values' => ['S', 'M']]]], ['title' => 'S', 'option1' => 'S', 'price' => 129900, 'inventory_quantity' => 3]);
    $product->variants()->create(['title' => 'M', 'option1' => 'M', 'price' => 139900, 'inventory_quantity' => 0, 'store_id' => $store->id]);

    $this->get(HOST.'/products/linen-kurta')->assertOk()->assertInertia(fn ($p) => $p
        ->component('page')
        ->where('page.type', 'product')
        ->where('page.sections.0.type', 'product_main')
        ->where('context.product.title', 'Linen Kurta')
        ->where('context.product.options.0.name', 'Size')
        ->where('context.product.variants.0.price', 129900)
        ->where('context.product.variants.0.inStock', true)
        ->where('context.product.variants.1.inStock', false)
        ->where('page.seoTitle', 'Linen Kurta - Acme Threads'));
});

test('draft archived missing and other stores products 404', function () {
    $store = shop();
    makeProduct($store, ['slug' => 'draft-one', 'status' => 'draft']);
    $other = Store::factory()->create(['slug' => 'beta']);
    makeProduct($other, ['slug' => 'beta-only']);
    app(CurrentStore::class)->set($store);

    foreach (['draft-one', 'beta-only', 'nope'] as $slug) {
        $this->get(HOST."/products/$slug")->assertNotFound();
    }
});

test('related products put the same category first and are topped up with the newest', function () {
    $store = shop();
    $category = Category::create(['title' => 'Kurtas', 'slug' => 'kurtas']);
    $a = makeProduct($store, ['title' => 'A', 'slug' => 'a']);
    $b = makeProduct($store, ['title' => 'B', 'slug' => 'b']);
    $c = makeProduct($store, ['title' => 'C', 'slug' => 'c']);
    $a->categories()->attach($category->id);
    $b->categories()->attach($category->id);

    $this->get(HOST.'/products/a')->assertInertia(fn ($p) => $p
        ->where('data.related.products', fn ($products) => collect($products)->pluck('title')->all() === ['B', 'C']));
});

test('category pages list sort and paginate products', function () {
    $store = shop();
    $category = Category::create(['title' => 'Sarees', 'slug' => 'sarees', 'description' => 'Woven', 'is_visible' => true]);
    foreach (range(1, 30) as $i) {
        makeProduct($store, ['title' => "Saree $i", 'slug' => "saree-$i"], ['price' => $i * 1000])->categories()->attach($category->id);
    }
    makeProduct($store, ['title' => 'Not in category', 'slug' => 'other']);

    $this->get(HOST.'/categories/sarees?sort=price_asc')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'category')
        ->where('context.listing.title', 'Sarees')
        ->where('context.listing.total', 30)
        ->where('context.listing.lastPage', 2)
        ->has('context.listing.products', 24)
        ->where('context.listing.products.0.price', 1000));

    $this->get(HOST.'/categories/sarees?page=2')->assertInertia(fn ($p) => $p->has('context.listing.products', 6));
    $this->get(HOST.'/categories/sarees?sort=evil')->assertSessionHasErrors('sort');
});

test('hidden and unknown categories 404 and search finds products', function () {
    $store = shop();
    Category::create(['title' => 'Secret', 'slug' => 'secret', 'is_visible' => false]);
    makeProduct($store, ['title' => 'Red Silk Saree', 'slug' => 'red-silk']);
    makeProduct($store, ['title' => 'Blue Shirt', 'slug' => 'blue-shirt']);

    $this->get(HOST.'/categories/secret')->assertNotFound();
    $this->get(HOST.'/categories/nope')->assertNotFound();
    $this->get(HOST.'/search?q=silk')->assertOk()->assertInertia(fn ($p) => $p
        ->where('context.listing.total', 1)->where('context.listing.products.0.title', 'Red Silk Saree'));
    $this->get(HOST.'/search?q=')->assertInertia(fn ($p) => $p->where('context.listing.total', 0));
    $this->get(HOST.'/search?q=%25')->assertInertia(fn ($p) => $p->where('context.listing.total', 0));
});

test('items can be added updated and removed and the header count follows', function () {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'], ['price' => 50000, 'inventory_quantity' => 5])->variants[0];

    addToCart($this, $variant->id, 2)->assertSessionHasNoErrors();
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p
        ->where('cart.count', 2)
        ->where('context.cart.lines.0.qty', 2)
        ->where('context.cart.subtotal', 100000));

    $this->post(HOST.'/cart/update', ['variant_id' => $variant->id, 'quantity' => 4]);
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('cart.count', 4));

    $this->post(HOST.'/cart/remove', ['variant_id' => $variant->id]);
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('cart.count', 0)->has('context.cart.lines', 0));
});

test('the cart never exceeds stock and refuses sold out or unavailable items', function () {
    $store = shop();
    $low = makeProduct($store, ['slug' => 'low'], ['inventory_quantity' => 2])->variants[0];
    $gone = makeProduct($store, ['slug' => 'gone'], ['inventory_quantity' => 0])->variants[0];
    $draft = makeProduct($store, ['slug' => 'dr', 'status' => 'draft'])->variants[0];

    addToCart($this, $low->id, 5)->assertSessionHasErrors('cart');
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.lines.0.qty', 2));

    addToCart($this, $gone->id)->assertSessionHasErrors('cart');
    addToCart($this, $draft->id)->assertSessionHasErrors('cart');
    addToCart($this, 999999)->assertSessionHasErrors('cart');
});

test('cart lines drop to live stock and disappear when a product is withdrawn', function () {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'], ['inventory_quantity' => 5])->variants[0];
    addToCart($this, $variant->id, 5);

    $variant->update(['inventory_quantity' => 2]);
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.lines.0.qty', 2));

    Product::query()->update(['status' => 'archived']);
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->has('context.cart.lines', 0));
});

test('prices come from the server, not the browser', function () {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'], ['price' => 50000])->variants[0];

    $this->post(HOST.'/cart/add', ['variant_id' => $variant->id, 'quantity' => 1, 'price' => 1]);
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.subtotal', 50000));
});

test('discount codes apply and bad ones are explained', function () {
    $store = shop();
    Discount::create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'store_id' => $store->id]);
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 0], ['price' => 100000])->variants[0];
    addToCart($this, $variant->id);

    $this->post(HOST.'/cart/discount', ['code' => 'nope'])->assertSessionHasErrors('discount_code');
    $this->post(HOST.'/cart/discount', ['code' => 'save10'])->assertSessionHasNoErrors();
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.discountCode', 'SAVE10')->where('context.cart.discountTotal', 10000));

    $this->post(HOST.'/cart/discount', ['code' => ''])->assertSessionHasNoErrors();
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.discountCode', null));
});

test('checkout offers shipping rates and cash on delivery', function () {
    $store = shop();
    $store->updateSettings(['cod_fee' => 4000]);
    ShippingRate::create(['store_id' => $store->id, 'name' => 'Standard', 'price' => 6000]);
    ShippingRate::create(['store_id' => $store->id, 'name' => 'Express', 'price' => 12000]);
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 0], ['price' => 100000])->variants[0];
    addToCart($this, $variant->id);

    $this->get(HOST.'/checkout')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'checkout')
        ->where('context.paymentMethods.0.id', 'cod')
        ->where('context.cart.shippingOptions.0.name', 'Standard')
        ->where('context.cart.shippingTotal', 6000)
        ->where('context.cart.codFee', 4000)
        ->where('context.cart.total', 110000));

    $express = ShippingRate::query()->where('name', 'Express')->first();
    $this->get(HOST.'/checkout?shipping='.$express->id)->assertInertia(fn ($p) => $p->where('context.cart.shippingTotal', 12000)->where('context.cart.total', 116000));
});

test('placing an order creates it reduces stock clears the cart and shows the confirmation', function () {
    $store = shop();
    ShippingRate::create(['store_id' => $store->id, 'name' => 'Standard', 'price' => 6000]);
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 12], ['price' => 112000, 'inventory_quantity' => 5])->variants[0];
    addToCart($this, $variant->id, 2);

    $quoted = $this->get(HOST.'/checkout?state=Karnataka')->viewData('page')['props']['context']['cart']['total'];
    $rate = ShippingRate::query()->first();

    $response = $this->post(HOST.'/checkout', checkoutPayload(['shipping_rate_id' => $rate->id]));

    $order = Order::query()->first();
    $response->assertRedirectContains('/orders/'.$order->public_token);

    expect($order->source)->toBe('online_store')
        ->and($order->payment_method)->toBe('cod')
        ->and($order->payment_status)->toBe('pending')
        ->and($order->total)->toBe($quoted)
        ->and($order->shipping_total)->toBe(6000)
        ->and($order->is_interstate)->toBeFalse()
        ->and($order->shipping_address['pincode'])->toBe('560001')
        ->and($variant->refresh()->inventory_quantity)->toBe(3)
        ->and(Customer::query()->first()->phone)->toBe('9876543210');

    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('cart.count', 0));

    $this->get(HOST.'/orders/'.$order->public_token)->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'order_status')
        ->where('context.order.number', $order->number)
        ->where('context.order.total', $order->total)
        ->where('context.order.address.name', 'Asha Rao')
        ->where('context.order.items.0.quantity', 2));
});

test('checkout validates the customers details', function (array $overrides, string $field) {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'])->variants[0];
    addToCart($this, $variant->id);

    $this->post(HOST.'/checkout', checkoutPayload($overrides))->assertSessionHasErrors($field);
    expect(Order::query()->count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad phone' => [['phone' => '12345'], 'phone'],
    'bad email' => [['email' => 'nope'], 'email'],
    'no address' => [['line1' => ''], 'line1'],
    'bad pin' => [['pincode' => '0123'], 'pincode'],
    'bad state' => [['state' => 'Atlantis'], 'state'],
    'unknown payment' => [['payment_method' => 'bitcoin'], 'payment_method'],
]);

test('checkout refuses cash on delivery when the store has turned it off', function () {
    $store = shop();
    $store->updateSettings(['cod_enabled' => false]);
    $variant = makeProduct($store, ['slug' => 'p1'])->variants[0];
    addToCart($this, $variant->id);

    $this->get(HOST.'/checkout')->assertInertia(fn ($p) => $p->has('context.paymentMethods', 0));
    $this->post(HOST.'/checkout', checkoutPayload())->assertSessionHasErrors('payment_method');
    expect(Order::query()->count())->toBe(0);
});

test('an empty cart cannot check out and goes back to the cart', function () {
    shop();

    $this->post(HOST.'/checkout', checkoutPayload())->assertRedirect('/cart');
    expect(Order::query()->count())->toBe(0);
});

test('stock that runs out at the last moment is reported on the cart', function () {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'], ['inventory_quantity' => 2])->variants[0];
    addToCart($this, $variant->id, 2);
    // The last unit sells elsewhere between the cart and the order.
    $variant->update(['inventory_quantity' => 0, 'allow_backorder' => false]);

    $this->post(HOST.'/checkout', checkoutPayload())->assertRedirect('/cart');
    expect(Order::query()->count())->toBe(0);
});

test('a discount is honoured at checkout and counted once', function () {
    $store = shop();
    $discount = Discount::create(['code' => 'FIVE', 'type' => 'fixed', 'value' => 5000, 'usage_limit' => 1, 'store_id' => $store->id]);
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 0], ['price' => 100000])->variants[0];
    addToCart($this, $variant->id);
    $this->post(HOST.'/cart/discount', ['code' => 'FIVE']);

    $this->post(HOST.'/checkout', checkoutPayload())->assertSessionHasNoErrors();

    expect(Order::query()->first()->total)->toBe(95000)->and($discount->refresh()->used_count)->toBe(1);
});

test('order links only work with the full token and only on the right store', function () {
    $store = shop();
    $variant = makeProduct($store, ['slug' => 'p1'])->variants[0];
    addToCart($this, $variant->id);
    $this->post(HOST.'/checkout', checkoutPayload());
    $order = Order::query()->first();

    $this->get(HOST.'/orders/'.substr($order->public_token, 0, 10))->assertNotFound();
    $this->get(HOST.'/orders/'.str_repeat('a', 32))->assertNotFound();
    $this->get(HOST.'/orders/'.$order->number)->assertNotFound();

    Store::factory()->create(['slug' => 'beta']);
    app(StorefrontProvisioner::class)->ensure(Store::query()->where('slug', 'beta')->first());
    $this->get('http://beta.shops.test/orders/'.$order->public_token)->assertNotFound();
});

test('the cart and checkout total matches what the order is saved with under exclusive gst', function () {
    $store = shop();
    $store->updateSettings(['prices_include_tax' => false, 'cod_fee' => 2500]);
    ShippingRate::create(['store_id' => $store->id, 'name' => 'Std', 'price' => 5000]);
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 18], ['price' => 100000])->variants[0];
    addToCart($this, $variant->id, 3);

    $quoted = $this->get(HOST.'/checkout?state=Maharashtra')->viewData('page')['props']['context']['cart'];
    $this->post(HOST.'/checkout', checkoutPayload(['state' => 'Maharashtra']));

    $order = Order::query()->first();
    expect($order->total)->toBe($quoted['total'])
        ->and($order->tax_total)->toBe($quoted['taxTotal'])
        ->and($order->is_interstate)->toBeTrue()
        ->and($order->total)->toBe(300000 + 54000 + 5000 + 2500);
});

test('system pages must keep their essential section', function () {
    $schema = StarterContent::system('cart');
    expect(PageSchema::normalise($schema, 'cart')['sections'])->toHaveCount(1);

    $schema['sections'] = [];
    expect(fn () => PageSchema::normalise($schema, 'cart'))->toThrow(ValidationException::class);

    // A product section cannot live on the cart page, and the cart section not on the home page.
    expect(fn () => PageSchema::normalise(StarterContent::system('product'), 'cart'))->toThrow(ValidationException::class)
        ->and(fn () => PageSchema::normalise(StarterContent::system('cart'), 'home'))->toThrow(ValidationException::class);
});

test('storefront commerce routes are not reachable on the app host', function () {
    $this->get('http://localhost/cart')->assertNotFound();
    $this->get('http://localhost/checkout')->assertNotFound();
});

test('a category can be filtered by availability and price range', function () {
    $store = shop();
    $category = Category::create(['title' => 'Bags', 'slug' => 'bags', 'is_visible' => true]);
    $cheap = makeProduct($store, ['title' => 'Cheap bag'], ['price' => 50000, 'inventory_quantity' => 5]);
    $dear = makeProduct($store, ['title' => 'Dear bag'], ['price' => 500000, 'inventory_quantity' => 5]);
    $gone = makeProduct($store, ['title' => 'Gone bag'], ['price' => 100000, 'inventory_quantity' => 0]);
    $category->products()->attach([$cheap->id, $dear->id, $gone->id]);

    $titles = fn ($page) => collect($page->toArray()['props']['context']['listing']['products'])->pluck('title')->sort()->values()->all();

    $this->get(HOST.'/categories/bags')->assertInertia(fn ($p) => expect($titles($p))->toBe(['Cheap bag', 'Dear bag', 'Gone bag']));

    $this->get(HOST.'/categories/bags?stock=in')->assertInertia(fn ($p) => expect($titles($p))->toBe(['Cheap bag', 'Dear bag']));
    $this->get(HOST.'/categories/bags?min=1000&max=6000')->assertInertia(fn ($p) => expect($titles($p))->toBe(['Dear bag', 'Gone bag'])
        ->and($p->toArray()['props']['context']['listing']['filters'])->toBe(['stock' => null, 'min' => 1000, 'max' => 6000]));
    $this->get(HOST.'/categories/bags?stock=in&max=1000')->assertInertia(fn ($p) => expect($titles($p))->toBe(['Cheap bag']));

    $this->get(HOST.'/categories/bags?stock=weird')->assertSessionHasErrors('stock');
    $this->get(HOST.'/categories/bags?min=abc')->assertSessionHasErrors('min');
});

test('related products rank shared tags above products with nothing in common', function () {
    $store = shop();
    $a = makeProduct($store, ['title' => 'A', 'slug' => 'a', 'tags' => ['cotton']]);
    makeProduct($store, ['title' => 'Newest', 'slug' => 'newest']);
    makeProduct($store, ['title' => 'Cotton twin', 'slug' => 'twin', 'tags' => ['Cotton']]);
    makeProduct($store, ['title' => 'Newest unrelated', 'slug' => 'newest-2']);

    $this->get(HOST.'/products/a')->assertInertia(fn ($p) => $p
        ->where('data.related.products.0.title', 'Cotton twin')->has('data.related.products', 3));
});
