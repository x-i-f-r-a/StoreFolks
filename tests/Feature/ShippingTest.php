<?php

use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Shipping\ShippingFlow;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function shipShop(): Store
{
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);
    app(CurrentStore::class)->set($store);

    return $store;
}

function shipOrder(Store $store, string $method = 'cod'): Order
{
    $product = makeProduct($store, ['title' => 'Linen Shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 9, 'weight_grams' => 400]);

    return app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->variants->first()->id, 'quantity' => 2]],
        'email' => 'asha@example.com', 'phone' => '9876543210', 'payment_method' => $method,
        'shipping_address' => ['name' => 'Asha Rao', 'phone' => '9876543210', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
    ], null, 'admin');
}

function enableShiprocket(Store $store): void
{
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'shiprocket');
    $apps->saveSettings($store, 'shiprocket', ['email' => 'api@acme.test', 'password' => 'pw', 'pickup_location' => 'Home Warehouse']);
}

function enableDelhivery(Store $store): void
{
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'delhivery');
    $apps->saveSettings($store, 'delhivery', ['api_token' => 'tok', 'pickup_location' => 'Main Hub', 'mode' => 'test']);
}

function fakeShiprocket(string $status = 'IN TRANSIT'): void
{
    Http::fake([
        '*/auth/login' => Http::response(['token' => 'jwt']),
        '*/orders/create/adhoc' => Http::response(['order_id' => 55, 'shipment_id' => 77]),
        '*/courier/assign/awb' => Http::response(['response' => ['data' => ['awb_code' => 'SR123', 'courier_name' => 'Xpressbees']]]),
        '*/courier/generate/pickup' => Http::response(['pickup_status' => 1]),
        '*/courier/generate/label' => Http::response(['label_url' => 'https://label.test/77.pdf']),
        '*/courier/track/awb/*' => Http::response(['tracking_data' => ['shipment_track' => [['current_status' => $status]]]]),
    ]);
}

test('a courier is offered on the order only while its app is on and set up', function () {
    $store = shipShop();
    $order = shipOrder($store);
    $owner = $store->owner;

    $this->actingAs($owner)->get(route('orders.show', $order))->assertInertia(fn ($p) => $p->has('carriers', 0));

    app(AppInstaller::class)->enable($store, 'shiprocket');
    $this->actingAs($owner)->get(route('orders.show', $order))->assertInertia(fn ($p) => $p->has('carriers', 0));

    enableShiprocket($store);
    $this->actingAs($owner)->get(route('orders.show', $order))->assertInertia(fn ($p) => $p->where('carriers.0.id', 'shiprocket'));
});

test('shiprocket books the order, fulfils it with the awb, and sends the right data', function () {
    $store = shipShop();
    enableShiprocket($store);
    fakeShiprocket();
    $order = shipOrder($store);

    $this->actingAs($store->owner)->post(route('orders.fulfill', $order), [
        'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'carrier' => 'shiprocket',
    ])->assertSessionHasNoErrors();

    $f = Fulfillment::query()->firstOrFail();
    expect($f->tracking_number)->toBe('SR123')->and($f->tracking_company)->toBe('Xpressbees')->and($f->carrier)->toBe('shiprocket')
        ->and($f->label_url)->toBe('https://label.test/77.pdf')->and($f->delivery_status)->toBe('booked')
        ->and($order->refresh()->fulfillment_status)->toBe('fulfilled');

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/orders/create/adhoc')
        && $r['payment_method'] === 'COD' && $r['pickup_location'] === 'Home Warehouse'
        && $r['billing_pincode'] === '560001' && $r['weight'] == 0.8 && $r['order_items'][0]['units'] === 2 && $r['order_items'][0]['selling_price'] == 1000);
});

test('a courier that refuses the shipment leaves the order unfulfilled and says why', function () {
    $store = shipShop();
    enableShiprocket($store);
    Http::fake([
        '*/auth/login' => Http::response(['token' => 'jwt']),
        '*/orders/create/adhoc' => Http::response(['message' => 'Wrong Pickup location'], 422),
    ]);
    $order = shipOrder($store);

    $this->actingAs($store->owner)->post(route('orders.fulfill', $order), [
        'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'carrier' => 'shiprocket',
    ])->assertSessionHasErrors('carrier');

    expect(Fulfillment::query()->count())->toBe(0)->and($order->refresh()->fulfillment_status)->toBe('unfulfilled');
});

test('an expired shiprocket login is renewed once and the call retried', function () {
    $store = shipShop();
    enableShiprocket($store);
    Cache::flush();
    Http::fake([
        '*/auth/login' => Http::sequence()->push(['token' => 'old'])->push(['token' => 'new']),
        '*/orders/create/adhoc' => Http::sequence()->push([], 401)->push(['order_id' => 1, 'shipment_id' => 2]),
        '*/courier/assign/awb' => Http::response(['response' => ['data' => ['awb_code' => 'SR9', 'courier_name' => 'Delhivery']]]),
        '*' => Http::response([]),
    ]);
    $order = shipOrder($store);

    app(ShippingFlow::class)->ship($order, $store, [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'shiprocket');

    expect(Fulfillment::query()->first()->tracking_number)->toBe('SR9');
});

test('delhivery creates the shipment with the token and the pickup location', function () {
    $store = shipShop();
    enableDelhivery($store);
    Http::fake(['staging-express.delhivery.com/api/cmu/create.json' => Http::response(['success' => true, 'packages' => [['waybill' => 'DL5550001', 'status' => 'Success', 'refnum' => '1001']]])]);
    $order = shipOrder($store, 'razorpay');

    $this->actingAs($store->owner)->post(route('orders.fulfill', $order), [
        'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'carrier' => 'delhivery',
    ])->assertSessionHasNoErrors();

    expect(Fulfillment::query()->first()->tracking_number)->toBe('DL5550001')->and(Fulfillment::query()->first()->label_url)->toBe('/shipping/delhivery/label/DL5550001');

    Http::assertSent(function ($r) {
        $data = json_decode($r['data'] ?? '{}', true);

        return $r->hasHeader('Authorization', 'Token tok') && ($data['pickup_location']['name'] ?? '') === 'Main Hub'
            && $data['shipments'][0]['payment_mode'] === 'Prepaid' && $data['shipments'][0]['pin'] === '560001' && $data['shipments'][0]['weight'] === 800;
    });
});

test('delhivery shows the reason when it rejects a shipment', function () {
    $store = shipShop();
    enableDelhivery($store);
    Http::fake(['*' => Http::response(['packages' => [['status' => 'Fail', 'remarks' => ['Pin code not serviceable']]]])]);
    $order = shipOrder($store);

    $response = $this->actingAs($store->owner)->post(route('orders.fulfill', $order), ['items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'carrier' => 'delhivery']);

    $response->assertSessionHasErrors('carrier');
    expect(session('errors')->first('carrier'))->toContain('Pin code not serviceable');
    expect(Fulfillment::query()->count())->toBe(0);
});

test('tracking updates the shipment, and a delivered cash on delivery order is marked paid', function () {
    $store = shipShop();
    enableShiprocket($store);
    fakeShiprocket('DELIVERED');
    $order = shipOrder($store);
    app(ShippingFlow::class)->ship($order, $store, [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'shiprocket');

    expect(app(ShippingFlow::class)->sync())->toBe(1);

    $f = Fulfillment::query()->first();
    expect($f->delivery_status)->toBe('delivered')->and($f->delivered_at)->not->toBeNull()->and($order->refresh()->payment_status)->toBe('paid');

    // Finished shipments are not asked about again.
    expect(app(ShippingFlow::class)->sync())->toBe(0);
});

test('a courier failure while tracking is skipped quietly and retried later', function () {
    $store = shipShop();
    enableShiprocket($store);
    fakeShiprocket();
    $order = shipOrder($store);
    app(ShippingFlow::class)->ship($order, $store, [['order_item_id' => $order->items->first()->id, 'quantity' => 2]], 'shiprocket');
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::fake(['*/auth/login' => Http::response(['token' => 'jwt']), '*/courier/track/awb/*' => Http::response([], 500)]);

    expect(app(ShippingFlow::class)->sync())->toBe(0);
    expect(Fulfillment::query()->first()->delivery_status)->toBe('booked');
});

test('the delhivery packing slip is only given for this stores own shipments', function () {
    $store = shipShop();
    enableDelhivery($store);
    Http::fake(['staging-express.delhivery.com/api/p/packing_slip*' => Http::response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf'])]);
    $order = shipOrder($store);
    $order->fulfillments()->create(['carrier' => 'delhivery', 'tracking_number' => 'DL5550001', 'items' => [], 'shipped_at' => now()]);

    $this->actingAs($store->owner)->get('/shipping/delhivery/label/DL5550001')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($store->owner)->get('/shipping/delhivery/label/NOTMINE123')->assertNotFound();
});
