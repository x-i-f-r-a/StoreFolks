<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;

const COD_HOST = 'http://acme.shops.test';

function codShop(array $rules = []): Store
{
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);
    app(CurrentStore::class)->set($store);
    $store->updateSettings(['cod' => $rules]);

    return $store;
}

function codCart($test, Store $store, int $price = 100000, int $qty = 1, array $product = []): ProductVariant
{
    $variant = makeProduct($store, ['slug' => 'p-'.uniqid(), 'gst_rate' => 0] + $product, ['price' => $price, 'inventory_quantity' => 50])->variants->first();
    $test->post(COD_HOST.'/cart/add', ['variant_id' => $variant->id, 'quantity' => $qty]);

    return $variant;
}

function codPlace($test, array $over = [])
{
    return $test->post(COD_HOST.'/checkout', array_merge([
        'name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'asha@example.com', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'payment_method' => 'cod',
    ], $over));
}

function codMethods($test, string $query = ''): array
{
    return $test->get(COD_HOST.'/checkout'.$query)->viewData('page')['props']['context'];
}

test('a store that never opened the app keeps the switch and fee it already had', function () {
    $store = Store::factory()->create(['slug' => 'acme', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);
    app(CurrentStore::class)->set($store);
    $store->updateSettings(['cod_fee' => 4000]);
    codCart($this, $store);

    $context = codMethods($this);
    expect($context['paymentMethods'][0]['id'])->toBe('cod')->and($context['paymentMethods'][0]['fee'])->toBe(4000)->and($context['cart']['codFee'])->toBe(4000);

    $store->updateSettings(['cod_enabled' => false]);
    expect(codMethods($this)['paymentMethods'])->toBe([]);
});

test('switching the app off removes cash on delivery everywhere', function () {
    $store = codShop(['enabled' => true]);
    codCart($this, $store);
    app(AppInstaller::class)->disable($store, 'cash-on-delivery');

    expect(codMethods($this)['paymentMethods'])->toBe([]);
    codPlace($this)->assertSessionHasErrors('payment_method');
    expect(Order::query()->count())->toBe(0);
});

test('the fee can be fixed or a percentage, and free above an order value', function () {
    $store = codShop(['enabled' => true, 'fee_type' => 'flat', 'fee_amount' => 5000, 'free_above' => 150000]);
    codCart($this, $store, price: 100000);
    expect(codMethods($this)['paymentMethods'][0]['fee'])->toBe(5000)->and(codMethods($this)['cart']['total'])->toBe(105000);

    codCart($this, $store, price: 60000);
    expect(codMethods($this)['paymentMethods'][0]['fee'])->toBe(0);

    $store->updateSettings(['cod' => ['enabled' => true, 'fee_type' => 'percent', 'fee_amount' => 2.5, 'free_above' => 0]]);
    expect(codMethods($this)['paymentMethods'][0]['fee'])->toBe((int) round(160000 * 0.025));
});

test('a placed order carries the fee the rules gave', function () {
    $store = codShop(['enabled' => true, 'fee_type' => 'flat', 'fee_amount' => 4900]);
    codCart($this, $store, price: 100000);

    codPlace($this)->assertSessionHasNoErrors();

    expect(Order::query()->first()->cod_fee)->toBe(4900)->and(Order::query()->first()->total)->toBe(104900);
});

test('order value limits hide it with a reason, and are enforced when placing', function () {
    $store = codShop(['enabled' => true, 'min_order' => 50000, 'max_order' => 200000]);
    codCart($this, $store, price: 30000);

    $context = codMethods($this);
    expect($context['paymentMethods'])->toBe([])->and($context['paymentUnavailable'][0]['reason'])->toContain('₹500');
    codPlace($this)->assertSessionHasErrors('payment_method');

    $store->updateSettings(['cod' => ['enabled' => true, 'min_order' => 0, 'max_order' => 20000]]);
    expect(codMethods($this)['paymentUnavailable'][0]['reason'])->toContain('up to ₹200');
});

test('areas: allowed states and PIN codes are checked when the address is known', function () {
    $store = codShop(['enabled' => true, 'states' => ['Karnataka'], 'block_pincodes' => ['560099'], 'allow_pincodes' => ['560001', '560099', '560002']]);
    codCart($this, $store);

    expect(codMethods($this, '?state=Kerala')['paymentUnavailable'][0]['reason'])->toContain('not available in Kerala');
    expect(codMethods($this, '?state=Karnataka')['paymentMethods'][0]['id'])->toBe('cod');

    codPlace($this, ['pincode' => '560099'])->assertSessionHasErrors(['payment_method' => 'Cash on delivery is not available for PIN code 560099. Please pay online.']);
    codPlace($this, ['pincode' => '560050'])->assertSessionHasErrors('payment_method');
    expect(Order::query()->count())->toBe(0);

    codPlace($this, ['pincode' => '560002'])->assertSessionHasNoErrors();
    expect(Order::query()->count())->toBe(1);
});

test('blocked numbers and emails are refused without saying why', function () {
    $store = codShop(['enabled' => true, 'block_contacts' => ['9876543210', 'bad@example.com']]);
    codCart($this, $store);

    $r = codPlace($this);
    $r->assertSessionHasErrors('payment_method');
    expect(session('errors')->first('payment_method'))->toBe(App\Apps\CashOnDelivery\Rules::REFUSE_GENERIC);

    codPlace($this, ['phone' => '9123456789', 'email' => 'Bad@Example.com'])->assertSessionHasErrors('payment_method');
    codPlace($this, ['phone' => '9123456789', 'email' => 'ok@example.com'])->assertSessionHasNoErrors();
});

test('one number cannot have more cash orders waiting than the limit', function () {
    $store = codShop(['enabled' => true, 'max_open_per_phone' => 1]);
    codCart($this, $store);

    codPlace($this)->assertSessionHasNoErrors();
    expect(Order::query()->count())->toBe(1);

    codCart($this, $store);
    codPlace($this)->assertSessionHasErrors('payment_method');
    expect(session('errors')->first('payment_method'))->toContain('already have 1 cash on delivery order');
    expect(Order::query()->count())->toBe(1);

    // Once the first is paid or cancelled, the number is free again.
    app(OrderService::class)->markPaid(Order::query()->first());
    codPlace($this)->assertSessionHasNoErrors();
    expect(Order::query()->count())->toBe(2);
});

test('products in an excluded category cannot be bought on cash', function () {
    $store = codShop(['enabled' => true]);
    $variant = codCart($this, $store, price: 100000);
    $category = Category::create(['title' => 'Jewellery', 'slug' => 'jewellery', 'is_visible' => true]);
    $variant->product->categories()->attach($category->id);
    $store->updateSettings(['cod' => ['enabled' => true, 'exclude_categories' => [$category->id]]]);

    expect(codMethods($this)['paymentUnavailable'][0]['reason'])->toContain('some items in your cart');
    codPlace($this)->assertSessionHasErrors('payment_method');
});

test('the merchant saves rules on the app page, with lists cleaned up', function () {
    $store = actingAsOwner($this);

    $this->get(route('cod.show'))->assertInertia(fn ($p) => $p->component('apps/cash-on-delivery/index')->where('rules.enabled', true)->has('stats'));

    $this->put(route('cod.update'), [
        'enabled' => true, 'label' => 'Pay on delivery', 'note' => 'Keep the exact change ready.', 'fee_type' => 'flat', 'fee_amount' => 4900, 'free_above' => 200000,
        'min_order' => 30000, 'max_order' => 500000, 'states' => ['Karnataka'], 'allow_pincodes' => "560001, 560002\nabc 12345", 'block_pincodes' => '560099',
        'block_contacts' => "+91 98765 43210\nBAD@Example.com\nnonsense", 'max_open_per_phone' => 2, 'exclude_categories' => [],
    ])->assertSessionHasNoErrors();

    $rules = App\Apps\CashOnDelivery\Rules::for($store->refresh());
    expect($rules['label'])->toBe('Pay on delivery')->and($rules['allow_pincodes'])->toBe(['560001', '560002'])->and($rules['block_contacts'])->toBe(['9876543210', 'bad@example.com'])
        ->and($rules['fee_amount'])->toBe(4900)->and($rules['max_open_per_phone'])->toBe(2);
});

test('the rules page refuses nonsense', function () {
    actingAsOwner($this);
    $base = ['enabled' => true, 'label' => 'Cash', 'fee_type' => 'percent', 'fee_amount' => 80, 'free_above' => 0, 'min_order' => 0, 'max_order' => 0, 'max_open_per_phone' => 0];

    $this->put(route('cod.update'), $base)->assertSessionHasErrors('fee_amount');
    $this->put(route('cod.update'), ['fee_type' => 'flat', 'fee_amount' => 0, 'min_order' => 90000, 'max_order' => 10000] + $base)->assertSessionHasErrors('max_order');
    $this->put(route('cod.update'), ['label' => ''] + $base)->assertSessionHasErrors('label');
});
