<?php

use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Http;

const META_HOST = 'http://acme.shops.test';

function metaShop(bool $withToken = true, array $extra = []): Store
{
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);
    app(CurrentStore::class)->set($store);
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'meta-pixel');
    $apps->saveSettings($store, 'meta-pixel', ['pixel_id' => '123456789012345', 'access_token' => $withToken ? 'EAAtoken' : ''] + $extra);

    return $store;
}

/** @return array<int, array<string, mixed>> */
function metaEvents($test, string $url): array
{
    $tracking = $test->get(META_HOST.$url)->viewData('page')['props']['tracking'] ?? [];

    return collect($tracking)->firstWhere('provider', 'meta')['events'] ?? [];
}

/** @return array<int, array<string, mixed>> The bodies sent to Meta's Conversions API. */
function metaSent(): array
{
    return collect(Http::recorded())->map(fn ($pair) => $pair[0])->filter(fn ($r) => str_contains($r->url(), 'graph.facebook.com'))->map(fn ($r) => json_decode(json_encode($r->data()), true))->values()->all();
}

function metaOrder(Store $store, string $method, string $source = 'online_store'): Order
{
    $product = Illuminate\Support\Facades\DB::table('product_variants')->first() ? App\Models\ProductVariant::query()->first() : makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 9])->variants->first();

    return app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->id, 'quantity' => 1]], 'email' => 'a@example.com', 'phone' => '9876543210', 'payment_method' => $method,
        'shipping_address' => ['name' => 'Asha Rao', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, $source);
}

test('nothing is tracked until the app is on and has a pixel id', function () {
    $store = Store::factory()->create(['slug' => 'acme', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);

    expect($this->get(META_HOST.'/')->viewData('page')['props']['tracking'])->toBe([]);

    app(AppInstaller::class)->enable($store, 'meta-pixel');
    app(AppInstaller::class)->saveSettings($store, 'meta-pixel', ['pixel_id' => 'not-a-number']);
    expect($this->get(META_HOST.'/')->viewData('page')['props']['tracking'])->toBe([]);
});

test('pages report a page view, and product pages a view of the product', function () {
    $store = metaShop();
    makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'shirt'], ['price' => 129900]);

    expect(array_column(metaEvents($this, '/'), 'name'))->toBe(['PageView']);

    $product = collect(metaEvents($this, '/products/shirt'))->keyBy('name');
    expect($product->keys()->all())->toBe(['PageView', 'ViewContent'])
        ->and($product['ViewContent']['data']['value'])->toEqual(1299.0)->and($product['ViewContent']['data']['content_name'])->toBe('Linen Shirt');

    $tracking = $this->get(META_HOST.'/')->viewData('page')['props']['tracking'];
    expect($tracking[0]['id'])->toBe('123456789012345');
});

test('turning a report off leaves it out', function () {
    $store = metaShop(extra: ['track_view_content' => false]);
    makeProduct($store, ['slug' => 'shirt']);

    expect(array_column(metaEvents($this, '/products/shirt'), 'name'))->toBe(['PageView']);
});

test('adding to the cart is reported once by the server and once, with the same id, by the next page', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
    $store = metaShop();
    $variant = makeProduct($store, ['slug' => 'shirt'], ['price' => 100000])->variants->first();

    $this->post(META_HOST.'/cart/add', ['variant_id' => $variant->id, 'quantity' => 2]);

    $sent = metaSent();
    expect($sent)->toHaveCount(1)->and($sent[0]['data'][0]['event_name'])->toBe('AddToCart')->and($sent[0]['data'][0]['custom_data']['value'])->toEqual(2000.0);

    $events = collect(metaEvents($this, '/cart'))->keyBy('name');
    expect($events['AddToCart']['id'])->toBe($sent[0]['data'][0]['event_id']);

    // Shown only once.
    expect(array_column(metaEvents($this, '/cart'), 'name'))->not->toContain('AddToCart');
});

test('a cash on delivery order sends one purchase with hashed customer details and the same id the order page uses', function () {
    $store = metaShop(extra: ['test_event_code' => 'TEST123']);
    $variant = makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 5])->variants->first();
    $this->post(META_HOST.'/cart/add', ['variant_id' => $variant->id]);

    Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
    $this->post(META_HOST.'/checkout', ['name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'Asha@Example.com', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'payment_method' => 'cod']);

    $order = Order::query()->firstOrFail();
    $purchases = collect(metaSent())->filter(fn ($b) => $b['data'][0]['event_name'] === 'Purchase')->values();

    expect($purchases)->toHaveCount(1);
    $event = $purchases[0]['data'][0];
    expect($event['event_id'])->toBe('purchase_'.$order->id)->and($purchases[0]['test_event_code'])->toBe('TEST123')
        ->and($event['user_data']['em'])->toBe(hash('sha256', 'asha@example.com'))
        ->and($event['user_data']['ph'])->toBe(hash('sha256', '919876543210'))
        ->and(json_encode($event))->not->toContain('asha@example.com')->not->toContain('9876543210')
        ->and($event['custom_data']['order_id'])->toBe((string) $order->number);

    $page = collect(metaEvents($this, '/orders/'.$order->public_token))->firstWhere('name', 'Purchase');
    expect($page['id'])->toBe('purchase_'.$order->id)->and($page['data']['value'])->toEqual($order->total / 100);
});

test('an online order is reported when it is paid, not when it is placed, and cash collection is not a second sale', function () {
    Http::fake(['graph.facebook.com/*' => Http::response([])]);
    $store = metaShop();
    makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 9]);

    $online = metaOrder($store, 'razorpay');
    expect(metaSent())->toBe([]);
    expect(array_column(metaEvents($this, '/orders/'.$online->public_token), 'name'))->not->toContain('Purchase');

    app(OrderService::class)->markPaid($online);
    expect(metaSent())->toHaveCount(1);
    expect(array_column(metaEvents($this, '/orders/'.$online->public_token), 'name'))->toContain('Purchase');

    $cod = metaOrder($store, 'cod');
    expect(metaSent())->toHaveCount(2);
    app(OrderService::class)->markPaid($cod);
    expect(metaSent())->toHaveCount(2);
});

test('orders typed in by the merchant are not reported', function () {
    Http::fake(['graph.facebook.com/*' => Http::response([])]);
    $store = metaShop();
    makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 5]);

    metaOrder($store, 'cod', 'admin');

    expect(metaSent())->toBe([]);
});

test('without an access token only the browser reports, and a Meta outage never breaks the cart', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['error' => 'down'], 500)]);
    $store = metaShop(withToken: false);
    $variant = makeProduct($store, ['slug' => 'shirt'], ['price' => 100000])->variants->first();

    $this->post(META_HOST.'/cart/add', ['variant_id' => $variant->id])->assertRedirect();
    expect(metaSent())->toBe([])->and(array_column(metaEvents($this, '/cart'), 'name'))->toContain('AddToCart');

    app(AppInstaller::class)->saveSettings($store, 'meta-pixel', ['access_token' => 'EAAtoken']);
    $this->post(META_HOST.'/cart/add', ['variant_id' => $variant->id])->assertRedirect()->assertSessionHasNoErrors();
    expect(metaSent())->toHaveCount(1);
});

test('checkout visits report a checkout start once', function () {
    $store = metaShop();
    $variant = makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 5])->variants->first();
    $this->post(META_HOST.'/cart/add', ['variant_id' => $variant->id]);
    Http::fake(['graph.facebook.com/*' => Http::response([])]);

    $first = collect(metaEvents($this, '/checkout'))->firstWhere('name', 'InitiateCheckout');
    metaEvents($this, '/checkout');

    expect($first['data']['num_items'])->toBe(1)->and($first['data']['value'])->toEqual(1000.0);
    expect(collect(metaSent())->filter(fn ($b) => $b['data'][0]['event_name'] === 'InitiateCheckout'))->toHaveCount(1);
});

test('the browser cookies Meta sets are readable by the server', function () {
    Http::fake(['graph.facebook.com/*' => Http::response([])]);
    $store = metaShop();
    $variant = makeProduct($store, ['slug' => 'shirt'], ['price' => 100000])->variants->first();

    $this->withUnencryptedCookies(['_fbp' => 'fb.1.123.456', '_fbc' => 'fb.1.123.abc'])->post(META_HOST.'/cart/add', ['variant_id' => $variant->id]);

    $user = metaSent()[0]['data'][0]['user_data'];
    expect($user['fbp'])->toBe('fb.1.123.456')->and($user['fbc'])->toBe('fb.1.123.abc');
});
