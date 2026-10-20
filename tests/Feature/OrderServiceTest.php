<?php

use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Store;
use App\Services\OrderService;
use App\Services\TaxCalculator;
use App\Support\CurrentStore;
use Illuminate\Validation\ValidationException;

function placeOrder(Store $store, array $data = []): Order
{
    return app(OrderService::class)->create($store, array_merge([
        'payment_method' => 'cod',
        'shipping_address' => ['name' => 'Asha', 'line1' => '1 MG Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], $data));
}

test('gst is extracted from inclusive prices', function () {
    // Rs 1,120 inclusive of 12% = 120 tax.
    expect(TaxCalculator::taxOn(112000, 12, true))->toBe(12000)
        ->and(TaxCalculator::taxOn(100000, 12, false))->toBe(12000)
        ->and(TaxCalculator::taxOn(100000, 0, true))->toBe(0)
        ->and(TaxCalculator::split(12000, false))->toBe(['cgst' => 6000, 'sgst' => 6000, 'igst' => 0])
        ->and(TaxCalculator::split(12001, false))->toBe(['cgst' => 6000, 'sgst' => 6001, 'igst' => 0])
        ->and(TaxCalculator::split(12000, true))->toBe(['cgst' => 0, 'sgst' => 0, 'igst' => 12000]);
});

test('an order totals goods, shipping and cod fee with inclusive gst', function () {
    $store = actingAsOwner($this);
    $store->updateSettings(['cod_fee' => 5000]);
    $product = makeProduct($store, ['gst_rate' => 12], ['price' => 112000, 'inventory_quantity' => 10]);

    $order = placeOrder($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 2]],
        'shipping_amount' => 4900,
    ]);

    expect($order->number)->toBe(1001)
        ->and($order->subtotal)->toBe(224000)
        ->and($order->tax_total)->toBe(24000)
        ->and($order->shipping_total)->toBe(4900)
        ->and($order->cod_fee)->toBe(5000)
        ->and($order->total)->toBe(224000 + 4900 + 5000)
        ->and($order->is_interstate)->toBeFalse()
        ->and($order->invoice_number)->toBe('INV-1001')
        ->and($order->items)->toHaveCount(1);
});

test('exclusive prices add gst on top', function () {
    $store = actingAsOwner($this);
    $store->updateSettings(['prices_include_tax' => false]);
    $product = makeProduct($store, ['gst_rate' => 18], ['price' => 100000]);

    $order = placeOrder($store, ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]]]);

    expect($order->tax_total)->toBe(18000)->and($order->total)->toBe(118000);
});

test('orders to another state are marked interstate', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store);

    $order = placeOrder($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]],
        'shipping_address' => ['name' => 'Ravi', 'line1' => '2 Marine Dr', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400001'],
    ]);

    expect($order->is_interstate)->toBeTrue();
});

test('order numbers increment per store', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store);
    $items = [['variant_id' => $product->variants[0]->id, 'quantity' => 1]];

    expect(placeOrder($store, ['items' => $items])->number)->toBe(1001)
        ->and(placeOrder($store, ['items' => $items])->number)->toBe(1002);
});

test('placing an order deducts stock and logs it', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, [], ['inventory_quantity' => 5]);
    $variant = $product->variants[0];

    placeOrder($store, ['items' => [['variant_id' => $variant->id, 'quantity' => 3]]]);

    expect($variant->refresh()->inventory_quantity)->toBe(2);
    $this->assertDatabaseHas('inventory_adjustments', ['variant_id' => $variant->id, 'reason' => 'sale', 'delta' => -3, 'quantity_after' => 2]);
});

test('overselling is rejected unless backorders are allowed', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, [], ['inventory_quantity' => 1]);
    $variant = $product->variants[0];

    expect(fn () => placeOrder($store, ['items' => [['variant_id' => $variant->id, 'quantity' => 2]]]))
        ->toThrow(ValidationException::class);
    expect(Order::query()->count())->toBe(0);

    $variant->update(['allow_backorder' => true]);
    $order = placeOrder($store, ['items' => [['variant_id' => $variant->id, 'quantity' => 2]]]);
    expect($order->exists)->toBeTrue()->and($variant->refresh()->inventory_quantity)->toBe(-1);
});

test('percentage discounts reduce the order and tax proportionally', function () {
    $store = actingAsOwner($this);
    Discount::create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10]);
    $product = makeProduct($store, ['gst_rate' => 12], ['price' => 112000]);

    $order = placeOrder($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]],
        'discount_code' => 'save10',
    ]);

    expect($order->discount_total)->toBe(11200)
        ->and($order->total)->toBe(100800)
        ->and($order->tax_total)->toBe(10800)
        ->and(Discount::query()->first()->used_count)->toBe(1);
});

test('fixed and free shipping discounts apply', function () {
    $store = actingAsOwner($this);
    Discount::create(['code' => 'FLAT100', 'type' => 'fixed', 'value' => 10000]);
    Discount::create(['code' => 'FREESHIP', 'type' => 'free_shipping', 'value' => 0]);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 50000]);
    $items = [['variant_id' => $product->variants[0]->id, 'quantity' => 1]];

    expect(placeOrder($store, ['items' => $items, 'discount_code' => 'FLAT100'])->total)->toBe(40000);

    $free = placeOrder($store, ['items' => $items, 'discount_code' => 'FREESHIP', 'shipping_amount' => 9900]);
    expect($free->shipping_total)->toBe(0)->and($free->total)->toBe(50000);
});

test('invalid expired exhausted or under-minimum discounts are rejected', function (array $discount, string $code) {
    $store = actingAsOwner($this);
    Discount::create(array_merge(['code' => 'CODE', 'type' => 'percentage', 'value' => 10], $discount));
    $product = makeProduct($store, [], ['price' => 10000]);

    expect(fn () => placeOrder($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]],
        'discount_code' => $code,
    ]))->toThrow(ValidationException::class);
})->with([
    'unknown code' => [[], 'NOPE'],
    'inactive' => [['is_active' => false], 'CODE'],
    'expired' => [['ends_at' => now()->subDay()], 'CODE'],
    'not started' => [['starts_at' => now()->addDay()], 'CODE'],
    'used up' => [['usage_limit' => 1, 'used_count' => 1], 'CODE'],
    'below minimum' => [['min_subtotal' => 999999], 'CODE'],
]);

test('a new customer is created from order details and stats update', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 30000]);

    $order = placeOrder($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]],
        'customer' => ['first_name' => 'Asha', 'email' => 'asha@example.com'],
    ]);

    $customer = Customer::query()->first();
    expect($order->customer_id)->toBe($customer->id)
        ->and($customer->orders_count)->toBe(1)
        ->and($customer->total_spent)->toBe(30000);
});

test('fulfilling closes a paid order and tracks partial shipments', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 10000]);
    $order = placeOrder($store, ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 3]], 'mark_paid' => true]);
    $item = $order->items[0];
    $service = app(OrderService::class);

    $service->fulfill($order, [['order_item_id' => $item->id, 'quantity' => 1]], ['tracking_number' => 'DL123']);
    expect($order->refresh()->fulfillment_status)->toBe('partial')->and($order->status)->toBe('open');

    expect(fn () => $service->fulfill($order, [['order_item_id' => $item->id, 'quantity' => 5]]))->toThrow(ValidationException::class);

    $service->fulfill($order, [['order_item_id' => $item->id, 'quantity' => 2]]);
    expect($order->refresh()->fulfillment_status)->toBe('fulfilled')->and($order->status)->toBe('closed');
});

test('cancelling restocks and refunds a paid order but not a shipped one', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 10000, 'inventory_quantity' => 5]);
    $variant = $product->variants[0];
    $items = [['variant_id' => $variant->id, 'quantity' => 2]];
    $service = app(OrderService::class);

    $order = placeOrder($store, ['items' => $items, 'mark_paid' => true]);
    expect($variant->refresh()->inventory_quantity)->toBe(3);

    $service->cancel($order, 'Customer changed mind');
    expect($order->refresh()->status)->toBe('cancelled')
        ->and($order->payment_status)->toBe('refunded')
        ->and($order->refunded_total)->toBe(20000)
        ->and($variant->refresh()->inventory_quantity)->toBe(5);

    $shipped = placeOrder($store, ['items' => $items]);
    $service->fulfill($shipped, [['order_item_id' => $shipped->items[0]->id, 'quantity' => 2]]);
    expect(fn () => $service->cancel($shipped))->toThrow(ValidationException::class);
});

test('refunds are capped at what was paid and update the payment status', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 10000]);
    $service = app(OrderService::class);
    $order = placeOrder($store, ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]], 'mark_paid' => true]);

    expect(fn () => $service->refund($order, 20000))->toThrow(ValidationException::class);

    $service->refund($order, 4000, reason: 'Damaged');
    expect($order->refresh()->payment_status)->toBe('partially_refunded')->and($order->refunded_total)->toBe(4000);

    $service->refund($order, 6000);
    expect($order->refresh()->payment_status)->toBe('refunded');
});

test('unpaid orders cannot be refunded', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 10000]);
    $order = placeOrder($store, ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]]]);

    expect(fn () => app(OrderService::class)->refund($order, 1000))->toThrow(ValidationException::class);
});

test('the order screens and actions work end to end over http', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 12], ['price' => 112000]);

    $this->post(route('orders.store'), [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]],
        'payment_method' => 'cod',
        'customer' => ['first_name' => 'Asha', 'phone' => '9876543210'],
        'shipping_address' => ['name' => 'Asha', 'line1' => '1 MG Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001'],
    ])->assertRedirect();

    $order = Order::query()->first();
    $this->get(route('orders.show', $order))->assertOk()->assertInertia(fn ($p) => $p->component('orders/show')->where('tax.igst', 12000));
    $this->get(route('orders.invoice', $order))->assertOk()->assertInertia(fn ($p) => $p->component('orders/invoice'));
    $this->post(route('orders.paid', $order))->assertRedirect();
    $this->post(route('orders.fulfill', $order), ['items' => [['order_item_id' => $order->items[0]->id, 'quantity' => 1]], 'tracking_number' => 'X1'])->assertRedirect();
    $this->get(route('orders.index', ['view' => 'closed']))->assertInertia(fn ($p) => $p->has('orders.data', 1));

    expect($order->refresh()->status)->toBe('closed');
});

test('orders from another store are not accessible', function () {
    $mine = actingAsOwner($this);
    $other = Store::factory()->create();
    $product = makeProduct($other, ['gst_rate' => 0]);
    $order = placeOrder($other, ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 1]]]);
    app(CurrentStore::class)->set($mine);

    $this->get(route('orders.show', $order))->assertNotFound();
    $this->post(route('orders.paid', $order))->assertNotFound();
});
