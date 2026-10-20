<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;
use App\Support\CurrentStore;

test('every admin page renders for a store owner', function (string $routeName) {
    actingAsOwner($this);

    $this->get(route($routeName))->assertOk();
})->with([
    'dashboard', 'products.index', 'products.create', 'categories.index', 'categories.create',
    'inventory.index', 'orders.index', 'orders.create', 'customers.index', 'customers.create',
    'discounts.index', 'discounts.create', 'analytics', 'settings.store.edit', 'settings.payments.edit',
    'settings.shipping.index',
]);

test('admin pages require a store', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertRedirect(route('onboarding.show'));
})->with(['products.index', 'orders.index', 'customers.index', 'analytics']);

test('categories hold products in order and can be edited', function () {
    $store = actingAsOwner($this);
    $a = makeProduct($store, ['title' => 'A']);
    $b = makeProduct($store, ['title' => 'B']);

    $this->post(route('categories.store'), ['title' => 'New Arrivals', 'is_visible' => true, 'product_ids' => [$b->id, $a->id]])->assertRedirect();

    $category = Category::query()->first();
    expect($category->slug)->toBe('new-arrivals')
        ->and($category->products()->orderBy('position')->pluck('products.id')->all())->toBe([$b->id, $a->id]);

    $this->put(route('categories.update', $category), ['title' => 'Sale', 'is_visible' => false, 'product_ids' => [$a->id]])->assertRedirect();
    expect($category->refresh()->title)->toBe('Sale')->and($category->products()->count())->toBe(1);
});

test('categories reject products from another store', function () {
    $mine = actingAsOwner($this);
    $foreign = makeProduct(Store::factory()->create());
    app(CurrentStore::class)->set($mine);

    $this->post(route('categories.store'), ['title' => 'Hack', 'product_ids' => [$foreign->id]])->assertSessionHasErrors('product_ids.0');
});

test('inventory can be corrected and is logged', function () {
    $store = actingAsOwner($this);
    $variant = makeProduct($store, [], ['inventory_quantity' => 4])->variants[0];

    $this->patch(route('inventory.update', $variant), ['quantity' => 20, 'reason' => 'received'])->assertRedirect();

    expect($variant->refresh()->inventory_quantity)->toBe(20);
    $this->assertDatabaseHas('inventory_adjustments', ['variant_id' => $variant->id, 'delta' => 16, 'reason' => 'received', 'quantity_after' => 20]);
    $this->get(route('inventory.index', ['stock' => 'low']))->assertOk();
    $this->getJson(route('inventory.history', $variant))->assertOk()->assertJsonCount(1);
});

test('customers can be created with an address and validated', function () {
    actingAsOwner($this);

    $this->post(route('customers.store'), [
        'first_name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '9876543210',
        'address' => ['line1' => '1 MG Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001'],
    ])->assertRedirect();

    $customer = Customer::query()->first();
    expect($customer->addresses)->toHaveCount(1);
    $this->get(route('customers.show', $customer))->assertOk();

    $this->post(route('customers.store'), ['first_name' => 'Dup', 'email' => 'asha@example.com'])->assertSessionHasErrors('email');
    $this->post(route('customers.store'), ['first_name' => 'Bad', 'phone' => '123'])->assertSessionHasErrors('phone');
});

test('discounts validate type rules and code uniqueness', function () {
    actingAsOwner($this);

    $this->post(route('discounts.store'), ['code' => 'diwali10', 'type' => 'percentage', 'value' => 10])->assertRedirect();
    expect(Discount::query()->first()->code)->toBe('DIWALI10');

    $this->post(route('discounts.store'), ['code' => 'DIWALI10', 'type' => 'percentage', 'value' => 10])->assertSessionHasErrors('code');
    $this->post(route('discounts.store'), ['code' => 'BIG', 'type' => 'percentage', 'value' => 150])->assertSessionHasErrors('value');
    $this->post(route('discounts.store'), ['code' => 'SHIP', 'type' => 'free_shipping'])->assertRedirect();
    $this->post(route('discounts.store'), ['code' => 'DATES', 'type' => 'fixed', 'value' => 5000, 'starts_at' => '2026-12-01', 'ends_at' => '2026-11-01'])->assertSessionHasErrors('ends_at');
});

test('store settings and payments persist', function () {
    $store = actingAsOwner($this);

    $this->patch(route('settings.store.update'), [
        'name' => 'Kora Co', 'state' => 'Karnataka', 'gstin' => '29aaaaa0000a1z5',
        'prices_include_tax' => false, 'default_gst_rate' => 5, 'invoice_prefix' => 'KC-', 'low_stock_threshold' => 3,
    ])->assertSessionHasNoErrors();

    $store->refresh();
    expect($store->name)->toBe('Kora Co')
        ->and($store->gstin)->toBe('29AAAAA0000A1Z5')
        ->and($store->setting('prices_include_tax'))->toBeFalse()
        ->and($store->setting('invoice_prefix'))->toBe('KC-');

    $this->patch(route('settings.payments.update'), ['cod_enabled' => true, 'cod_fee' => 4900, 'customer_accounts' => 'optional'])->assertSessionHasNoErrors();
    expect($store->refresh()->setting('cod_fee'))->toBe(4900);
});

test('shipping rates can be managed', function () {
    actingAsOwner($this);

    $this->post(route('settings.shipping.store'), ['name' => 'Standard', 'price' => 6000])->assertRedirect();
    $this->post(route('settings.shipping.store'), ['name' => 'Free over 999', 'price' => 0, 'min_subtotal' => 99900])->assertRedirect();

    $rate = ShippingRate::query()->where('name', 'Standard')->first();
    $this->patch(route('settings.shipping.update', $rate), ['name' => 'Standard', 'price' => 7000])->assertRedirect();
    expect($rate->refresh()->price)->toBe(7000)
        ->and(ShippingRate::query()->where('name', 'Free over 999')->first()->appliesTo(100000))->toBeTrue()
        ->and(ShippingRate::query()->where('name', 'Free over 999')->first()->appliesTo(50000))->toBeFalse();

    $this->delete(route('settings.shipping.destroy', $rate))->assertRedirect();
    expect(ShippingRate::query()->count())->toBe(1);
});

test('analytics sums net sales excluding cancelled orders and refunds', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 100000]);
    $items = [['variant_id' => $product->variants[0]->id, 'quantity' => 1]];
    $service = app(OrderService::class);

    $service->create($store, ['items' => $items, 'payment_method' => 'cod']);
    $paid = $service->create($store, ['items' => $items, 'payment_method' => 'manual', 'mark_paid' => true]);
    $service->refund($paid, 30000);
    $cancelled = $service->create($store, ['items' => $items, 'payment_method' => 'cod']);
    $service->cancel($cancelled);

    $this->get(route('analytics', ['days' => 7]))->assertInertia(fn ($p) => $p
        ->where('summary.orders', 2)
        ->where('summary.sales', 100000 + 70000)
        ->where('topProducts.0.title', 'Linen Kurta')
        ->has('summary.series', 7));
});

test('the dashboard reports real totals and setup progress', function () {
    $store = actingAsOwner($this);
    makeProduct($store);

    $this->get(route('dashboard'))->assertInertia(fn ($p) => $p
        ->where('setupGuide', fn ($steps) => collect($steps)->firstWhere('key', 'add_product')['done'] === true));
});
