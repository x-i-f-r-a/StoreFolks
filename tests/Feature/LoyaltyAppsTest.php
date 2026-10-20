<?php

use App\Apps\Rewards\Models\RewardEntry;
use App\Apps\Rewards\RewardService;
use App\Apps\StoreCredit\CreditService;
use App\Apps\StoreCredit\Models\CreditEntry;
use App\Apps\WhatsApp\WhatsAppApp;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use App\Support\CurrentStore;
use Illuminate\Routing\Middleware\ThrottleRequests;

// accountShop(), ACCT, register() come from CustomerAccountsTest.php; makeProduct(), actingAsOwner() from Pest.php; addToCart() from StorefrontCommerceTest.php.

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

/** @return array{0: Store, 1: Product, 2: Customer} */
function loyaltyShop(array $apps = ['rewards', 'store-credit', 'whatsapp']): array
{
    $store = accountShop();

    foreach ($apps as $app) {
        app(AppInstaller::class)->enable($store, $app);
    }

    $product = makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'linen-shirt'], ['price' => 100000, 'inventory_quantity' => 50]);
    $customer = Customer::query()->create(['first_name' => 'Asha', 'last_name' => 'Rao', 'email' => 'asha@example.com', 'phone' => '9876543210', 'password' => 'secret-pass-1', 'account_created_at' => now()]);

    return [$store, $product, $customer];
}

function loyaltyOrder(Store $store, Product $product, ?Customer $customer, int $qty = 1, ?string $code = null): Order
{
    app(CurrentStore::class)->set($store);

    return app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->variants->first()->id, 'quantity' => $qty]],
        'customer_id' => $customer?->id, 'email' => $customer?->email ?? 'guest@example.com', 'payment_method' => 'cod', 'discount_code' => $code,
        'shipping_address' => ['name' => 'Asha Rao', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, 'admin');
}

test('the WhatsApp button needs a number, and the number is made safe for wa.me', function () {
    [$store] = loyaltyShop(['whatsapp']);

    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('widgets', []));

    app(AppInstaller::class)->saveSettings($store, 'whatsapp', ['phone' => '98765 43210', 'message' => 'Hello!', 'position' => 'left']);
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p
        ->where('widgets.0.type', 'whatsapp')->where('widgets.0.props.number', '919876543210')->where('widgets.0.props.text', 'Hello!')
        ->where('widgets.0.props.position', 'left')->where('widgets.0.props.productText', 'Hi, I am interested in {product}.'));

    app(AppInstaller::class)->disable($store, 'whatsapp');
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('widgets', []));

    expect(WhatsAppApp::number('+91 98765-43210'))->toBe('919876543210')
        ->and(WhatsAppApp::number('+1 (415) 555-0132'))->toBe('14155550132')
        ->and(WhatsAppApp::number('12345'))->toBeNull()
        ->and(WhatsAppApp::number('javascript:alert(1)'))->toBeNull()
        ->and(WhatsAppApp::number(''))->toBeNull();
});

test('a paid order earns coins once, a cancelled one takes them back and guests earn nothing', function () {
    [$store, $product, $customer] = loyaltyShop();
    $rewards = app(RewardService::class);

    // ₹1,000 at 2 coins per ₹100.
    $order = loyaltyOrder($store, $product, $customer);
    expect($rewards->balance($customer))->toBe(0);

    app(OrderService::class)->markPaid($order);
    app(OrderService::class)->markPaid($order->refresh());
    expect($rewards->balance($customer))->toBe(20);

    app(OrderService::class)->cancel($order->refresh(), 'changed mind', notifyCustomer: false);
    expect($rewards->balance($customer))->toBe(0);

    app(OrderService::class)->markPaid(loyaltyOrder($store, $product, null));
    expect(RewardEntry::query()->count())->toBe(2);
});

test('a part refund takes back only that share of the coins', function () {
    [$store, $product, $customer] = loyaltyShop();
    $order = loyaltyOrder($store, $product, $customer, 5);
    app(OrderService::class)->markPaid($order);
    expect(app(RewardService::class)->balance($customer))->toBe(100);

    app(OrderService::class)->refund($order->refresh(), (int) round($order->total / 2), notifyCustomer: false);
    $balance = app(RewardService::class)->balance($customer);
    expect($balance)->toBeGreaterThanOrEqual(49)->toBeLessThanOrEqual(51);
});

test('creating an account earns the welcome bonus, once', function () {
    $store = accountShop();
    app(AppInstaller::class)->enable($store, 'rewards');

    register($this)->assertRedirect('/account');

    $customer = Customer::query()->first();
    expect(app(RewardService::class)->balance($customer))->toBe(100);
    app(RewardService::class)->signup($customer);
    expect(RewardEntry::query()->where('reason', 'signup')->count())->toBe(1);
});

test('the cart offers coins and credit, and spending them takes money off and cannot be done twice', function () {
    [$store, $product, $customer] = loyaltyShop();
    RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => 300, 'reason' => 'adjust']);
    app(CreditService::class)->adjust($customer, 20000);

    $this->actingAs($customer, 'customer');
    addToCart($this, $product->variants->first()->id, 1);

    $this->get(ACCT.'/cart')->assertInertia(fn ($p) => $p
        ->where('context.cart.perks.0.id', 'rewards')->where('context.cart.perks.0.button', 'Use 300 coins')
        ->where('context.cart.perks.1.id', 'store-credit')->where('context.cart.perks.1.button', 'Use ₹200 credit'));

    // Coins: ₹300 off a ₹1,000 cart.
    $this->post(ACCT.'/rewards/redeem')->assertRedirect('/cart');
    $this->get(ACCT.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.discountTotal', 30000)->where('context.cart.discountCode', fn ($c) => str_starts_with($c, 'RWD-')));
    expect(app(RewardService::class)->balance($customer))->toBe(0);

    // One code per order.
    $this->post(ACCT.'/credit/redeem')->assertSessionHasErrors('discount_code');
    expect(app(CreditService::class)->balance($customer))->toBe(20000);

    // Spending more coins than there are is refused.
    $this->post(ACCT.'/rewards/redeem')->assertSessionHasErrors('discount_code');
});

test('credit spent on a cancelled order, or on a code that ran out, comes back', function () {
    [$store, $product, $customer] = loyaltyShop();
    $credit = app(CreditService::class);
    $credit->adjust($customer, 50000);

    $this->actingAs($customer, 'customer');
    addToCart($this, $product->variants->first()->id, 1);
    $this->post(ACCT.'/credit/redeem')->assertRedirect('/cart');
    expect($credit->balance($customer))->toBe(0);

    $code = Discount::query()->where('code', 'like', 'CR-%')->firstOrFail();
    expect($code->type)->toBe('fixed')->and($code->value)->toBe(50000)->and($code->usage_limit)->toBe(1);

    // Used on an order, then the order is cancelled.
    $order = loyaltyOrder($store, $product, $customer, 1, $code->code);
    expect($order->discount_total)->toBe(50000);
    app(OrderService::class)->cancel($order, 'changed mind', notifyCustomer: false);
    expect($credit->balance($customer))->toBe(50000)->and($code->refresh()->is_active)->toBeFalse();

    // A second code nobody uses: it runs out and the credit returns, but not before.
    $this->flushSession();
    $this->actingAs($customer, 'customer');
    addToCart($this, $product->variants->first()->id, 1);
    $this->post(ACCT.'/credit/redeem')->assertRedirect('/cart');
    expect($credit->balance($customer))->toBe(0)->and($credit->releaseUnused())->toBe(0);

    $this->travel(3)->hours();
    expect($credit->releaseUnused())->toBe(1)->and($credit->balance($customer))->toBe(50000)->and($credit->releaseUnused())->toBe(0);
});

test('unused reward codes give their coins back too', function () {
    [$store, $product, $customer] = loyaltyShop(['rewards']);
    RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => 400, 'reason' => 'adjust']);

    $this->actingAs($customer, 'customer');
    addToCart($this, $product->variants->first()->id, 1);
    $this->post(ACCT.'/rewards/redeem')->assertRedirect('/cart');
    expect(app(RewardService::class)->balance($customer))->toBe(0);

    $this->travel(3)->days();
    expect(app(RewardService::class)->releaseUnused())->toBe(1)->and(app(RewardService::class)->balance($customer))->toBe(400);
});

test('the product page says how many coins a purchase earns, and the pages need an account', function () {
    [$store, $product] = loyaltyShop();

    $this->get(ACCT.'/products/linen-shirt')->assertInertia(fn ($p) => $p->where('context.product.rewards.per100', 2));
    $this->get(ACCT.'/rewards')->assertOk()->assertInertia(fn ($p) => $p->component('rewards')->where('rewards.customer', null)->where('rewards.per100', 2));
    $this->get(ACCT.'/credit')->assertOk()->assertInertia(fn ($p) => $p->component('credit')->where('credit.customer', null));
    $this->post(ACCT.'/rewards/redeem')->assertRedirect('/account/login?next=/cart');

    // The floating Rewards button and the account menu link appear while the app is on.
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('widgets.0.type', 'rewards_pill'));
});

test('the merchant adds and removes coins and credit by hand', function () {
    [$store, , $customer] = loyaltyShop();
    actingAsOwner($this, $store);

    $this->get('/rewards')->assertOk()->assertInertia(fn ($p) => $p->component('apps/rewards/index'));
    $this->post('/rewards/adjust', ['email' => 'asha@example.com', 'points' => 250, 'note' => 'Sorry for the delay'])->assertRedirect();
    $this->post('/rewards/adjust', ['email' => 'asha@example.com', 'points' => -50])->assertRedirect();
    expect(app(RewardService::class)->balance($customer))->toBe(200);
    $this->get('/rewards')->assertInertia(fn ($p) => $p->where('totals.outstanding', 200)->where('members.data.0.coins', 200));

    $this->post('/rewards/adjust', ['email' => 'nobody@example.com', 'points' => 5])->assertSessionHasErrors('email');
    $this->post('/rewards/adjust', ['email' => 'asha@example.com', 'points' => 0])->assertSessionHasErrors('points');

    $this->get('/store-credit')->assertOk()->assertInertia(fn ($p) => $p->component('apps/store-credit/index'));
    $this->post('/store-credit/adjust', ['email' => 'asha@example.com', 'amount' => 75000, 'note' => 'Goodwill'])->assertRedirect();
    expect(app(CreditService::class)->balance($customer))->toBe(75000);
    $this->get('/store-credit')->assertInertia(fn ($p) => $p->where('totals.outstanding', 75000)->where('members.data.0.credit', 75000));
});

test('coins and credit never cross stores', function () {
    [$store, , $customer] = loyaltyShop();
    RewardEntry::query()->create(['customer_id' => $customer->id, 'points' => 100, 'reason' => 'adjust']);
    CreditEntry::query()->create(['customer_id' => $customer->id, 'amount' => 5000, 'reason' => 'adjust']);

    $other = Store::factory()->create(['slug' => 'beta']);
    app(CurrentStore::class)->set($other);

    expect(RewardEntry::query()->count())->toBe(0)->and(CreditEntry::query()->count())->toBe(0);
});
