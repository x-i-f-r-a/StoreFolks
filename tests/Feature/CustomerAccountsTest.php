<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Page;
use App\Models\Store;
use App\Notifications\Storefront\VerifyCustomerEmail;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

const ACCT = 'http://acme.shops.test';

function accountShop(array $settings = []): Store
{
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme Threads', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);

    if ($settings) {
        $store->updateSettings($settings);
    }

    return $store;
}

function acctCheckout(array $overrides = []): array
{
    return array_merge([
        'name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'asha@example.com',
        'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001',
        'payment_method' => 'cod',
    ], $overrides);
}

function register($test, array $overrides = [])
{
    return $test->post(ACCT.'/account/register', array_merge([
        'name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210',
        'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
    ], $overrides));
}

test('login and sign up pages render through the storefront with the right context', function () {
    accountShop();

    $this->get(ACCT.'/account/login')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'login')
        ->where('page.sections.0.type', 'customer_auth')
        ->where('context.auth.mode', 'login')
        ->where('customer.accounts', 'optional'));

    $this->get(ACCT.'/account/register?next=/checkout')->assertInertia(fn ($p) => $p
        ->where('context.auth.mode', 'register')
        ->where('context.auth.next', '/checkout')
        ->where('context.auth.fromCheckout', true)
        ->where('context.auth.guestCheckout', true));
});

test('a shopper can sign up, is logged in, and gets a confirmation email', function () {
    Notification::fake();
    accountShop();

    register($this)->assertRedirect('/account');

    $customer = Customer::query()->where('email', 'asha@example.com')->first();
    expect($customer->hasAccount())->toBeTrue()
        ->and($customer->hasVerifiedEmail())->toBeFalse()
        ->and($customer->first_name)->toBe('Asha')
        ->and($customer->password)->not->toBe('secret-pass-1');

    Notification::assertSentTo($customer, VerifyCustomerEmail::class);

    $this->get(ACCT.'/account')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'account')
        ->where('context.account.view', 'overview')
        ->where('context.account.customer.email', 'asha@example.com')
        ->where('customer.name', 'Asha'));
});

test('sign up validates input and refuses an email that already has an account', function () {
    Notification::fake();
    accountShop();

    register($this, ['password_confirmation' => 'different'])->assertSessionHasErrors('password');
    register($this, ['email' => 'nope'])->assertSessionHasErrors('email');
    register($this, ['phone' => '12345'])->assertSessionHasErrors('phone');

    register($this)->assertRedirect('/account');
    $this->post(ACCT.'/account/logout');
    register($this)->assertSessionHasErrors('email');
});

test('login works, fails safely and is rate limited', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout')->assertRedirect('/');

    $this->get(ACCT.'/account')->assertRedirect('/account/login?next=%2Faccount');

    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1'])->assertRedirect('/account');
    $this->get(ACCT.'/account')->assertOk();

    $this->post(ACCT.'/account/logout');

    foreach (range(1, 5) as $i) {
        $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'bad'.$i]);
    }

    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
});

test('login only sends shoppers to pages on the same store', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout');

    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1', 'next' => 'https://evil.example/steal'])->assertRedirect('/account');
    $this->post(ACCT.'/account/logout');
    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1', 'next' => '//evil.example'])->assertRedirect('/account');
    $this->post(ACCT.'/account/logout');
    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1', 'next' => '/checkout'])->assertRedirect('/checkout');
});

test('accounts are separate per store: the same email on another store is a different shopper', function () {
    Notification::fake();
    accountShop();
    register($this);

    $other = Store::factory()->create(['slug' => 'beta', 'name' => 'Beta']);
    app(StorefrontProvisioner::class)->ensure($other);

    // Not logged in on the other store, and the login there does not know this account.
    // A brand new browser session on the other store (the app instance is reused in tests, so reset the guard too).
    $this->flushSession();
    app('auth')->forgetGuards();
    $this->get('http://beta.shops.test/account')->assertRedirect('/account/login?next=%2Faccount');
    $this->post('http://beta.shops.test/account/login', ['email' => 'asha@example.com', 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
});

test('guest orders stay hidden until the email is confirmed, then show up', function () {
    Notification::fake();
    $store = accountShop();
    $product = makeProduct($store, ['title' => 'Linen Shirt'], ['price' => 100000, 'inventory_quantity' => 9]);

    // A guest buys first.
    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 1]);
    $this->post(ACCT.'/checkout', acctCheckout())->assertRedirect();
    $order = Order::query()->first();
    expect($order->customer_id)->not->toBeNull();

    // Later they sign up with the same email.
    $this->travel(10)->minutes();
    register($this)->assertRedirect('/account');
    $this->get(ACCT.'/account/orders')->assertInertia(fn ($p) => $p->where('context.account.orders', [])->where('context.account.hiddenOrders', 1));

    $customer = Customer::query()->first();
    $url = URL::temporarySignedRoute('storefront.account.verify', now()->addHour(), ['storeHost' => 'acme.shops.test', 'id' => $customer->id, 'hash' => sha1($customer->email)]);

    $this->get($url)->assertRedirect('/account');
    expect($customer->refresh()->hasVerifiedEmail())->toBeTrue();

    // The test app reuses one guard instance across requests; a real visitor's next request reloads them.
    app('auth')->forgetGuards();
    $this->get(ACCT.'/account/orders')->assertInertia(fn ($p) => $p
        ->where('context.account.hiddenOrders', 0)
        ->where('context.account.orders.0.number', $order->number));

    $this->get(ACCT.'/account/orders/'.$order->number)->assertInertia(fn ($p) => $p
        ->where('context.account.view', 'order')
        ->where('context.account.order.items.0.title', 'Linen Shirt'));
});

test('the confirmation link must be signed and match the address', function () {
    Notification::fake();
    accountShop();
    register($this);
    $customer = Customer::query()->first();

    $this->get(ACCT.'/account/verify/'.$customer->id.'/'.sha1($customer->email))->assertForbidden();

    $bad = URL::temporarySignedRoute('storefront.account.verify', now()->addHour(), ['storeHost' => 'acme.shops.test', 'id' => $customer->id, 'hash' => sha1('other@example.com')]);
    $this->get($bad)->assertForbidden();
    expect($customer->refresh()->hasVerifiedEmail())->toBeFalse();
});

test('a shopper cannot open another shoppers order', function () {
    Notification::fake();
    $store = accountShop();
    $product = makeProduct($store, [], ['price' => 50000, 'inventory_quantity' => 9]);

    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 1]);
    $this->post(ACCT.'/checkout', acctCheckout(['email' => 'someone@example.com']));
    $theirs = Order::query()->first();

    register($this, ['email' => 'asha@example.com']);
    $this->get(ACCT.'/account/orders/'.$theirs->number)->assertNotFound();
});

test('a shopper can edit their profile and change their password', function () {
    Notification::fake();
    accountShop();
    register($this);

    $this->put(ACCT.'/account/profile', ['name' => 'Asha K Rao', 'phone' => '9123456780', 'accepts_marketing' => true])->assertSessionHasNoErrors();
    $customer = Customer::query()->first();
    expect($customer->first_name)->toBe('Asha')->and($customer->last_name)->toBe('K Rao')->and($customer->accepts_marketing)->toBeTrue();

    $this->put(ACCT.'/account/password', ['current_password' => 'nope', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHasErrors('current_password');
    $this->put(ACCT.'/account/password', ['current_password' => 'secret-pass-1', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHasNoErrors();

    $this->post(ACCT.'/account/logout');
    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'brand-new-pass'])->assertRedirect('/account');
});

test('saved addresses can be added, made default, edited and removed', function () {
    Notification::fake();
    accountShop();
    register($this);

    $address = ['name' => 'Asha Rao', 'phone' => '9876543210', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'];

    $this->post(ACCT.'/account/addresses', $address)->assertSessionHasNoErrors();
    $this->post(ACCT.'/account/addresses', array_merge($address, ['line1' => '5 Park Street', 'city' => 'Kolkata', 'state' => 'West Bengal', 'pincode' => '700016', 'is_default' => true]));

    $customer = Customer::query()->first();
    expect($customer->addresses)->toHaveCount(2)
        ->and($customer->addresses()->where('is_default', true)->pluck('city')->all())->toBe(['Kolkata']);

    $first = $customer->addresses()->where('city', 'Bengaluru')->first();
    $this->put(ACCT.'/account/addresses/'.$first->id, array_merge($address, ['line1' => '99 New Road']))->assertSessionHasNoErrors();
    expect($first->refresh()->line1)->toBe('99 New Road');

    $this->post(ACCT.'/account/addresses', array_merge($address, ['pincode' => '123']))->assertSessionHasErrors('pincode');

    $this->get(ACCT.'/account/addresses')->assertInertia(fn ($p) => $p->where('context.account.addresses.0.city', 'Kolkata')->where('context.account.addresses.0.isDefault', true));

    $default = $customer->addresses()->where('is_default', true)->first();
    $this->delete(ACCT.'/account/addresses/'.$default->id);
    expect($customer->addresses()->count())->toBe(1)->and($customer->addresses()->first()->is_default)->toBeTrue();
});

test('a shopper cannot touch another shoppers address', function () {
    Notification::fake();
    $store = accountShop();

    $someone = Customer::create(['first_name' => 'Other', 'email' => 'other@example.com', 'password' => 'whatever-123', 'account_created_at' => now()]);
    $theirs = $someone->addresses()->create(['name' => 'Other', 'line1' => 'x', 'city' => 'y', 'state' => 'Goa', 'pincode' => '403001']);

    register($this);
    $this->delete(ACCT.'/account/addresses/'.$theirs->id)->assertNotFound();
    $this->put(ACCT.'/account/addresses/'.$theirs->id, ['name' => 'Hacked', 'phone' => '9876543210', 'line1' => 'z', 'city' => 'z', 'state' => 'Goa', 'pincode' => '403001'])->assertNotFound();
});

test('guest checkout needs an email and an order by a logged-in shopper is linked to them', function () {
    Notification::fake();
    $store = accountShop();
    $product = makeProduct($store, [], ['price' => 100000, 'inventory_quantity' => 9]);
    $variant = $product->variants->first()->id;

    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);
    $this->post(ACCT.'/checkout', acctCheckout(['email' => '']))->assertSessionHasErrors('email');

    register($this, ['email' => 'member@example.com']);
    $this->post(ACCT.'/checkout', acctCheckout(['email' => '', 'save_address' => true]))->assertRedirect();

    $order = Order::query()->latest('id')->first();
    $customer = Customer::query()->where('email', 'member@example.com')->first();
    expect($order->customer_id)->toBe($customer->id)->and($order->email)->toBe('member@example.com')
        ->and($customer->addresses()->count())->toBe(1);

    $this->get(ACCT.'/account')->assertInertia(fn ($p) => $p->where('context.account.stats.orders', 1));
});

test('the checkout form offers login for guests and prefills a saved address for members', function () {
    Notification::fake();
    $store = accountShop();
    $product = makeProduct($store, [], ['price' => 100000, 'inventory_quantity' => 9]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 1]);

    $this->get(ACCT.'/checkout')->assertInertia(fn ($p) => $p
        ->where('context.checkout.accounts', 'optional')
        ->where('context.checkout.guestAllowed', true)
        ->where('context.checkout.customer', null));

    register($this);
    $this->post(ACCT.'/account/addresses', ['name' => 'Asha Rao', 'phone' => '9876543210', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001']);

    $this->get(ACCT.'/checkout')->assertInertia(fn ($p) => $p
        ->where('context.checkout.customer.email', 'asha@example.com')
        ->where('context.checkout.customer.addresses.0.pincode', '560001'));
});

test('stores that require accounts send guests to log in before checkout', function () {
    Notification::fake();
    $store = accountShop(['customer_accounts' => 'required']);
    $product = makeProduct($store, [], ['price' => 100000, 'inventory_quantity' => 9]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 1]);

    $this->get(ACCT.'/checkout')->assertRedirect('/account/login?next=/checkout');
    $this->post(ACCT.'/checkout', acctCheckout())->assertRedirect('/account/login?next=/checkout');
    expect(Order::query()->count())->toBe(0);

    $this->get(ACCT.'/account/login?next=/checkout')->assertInertia(fn ($p) => $p->where('context.auth.guestCheckout', false));

    register($this);
    $this->get(ACCT.'/checkout')->assertOk();
    $this->post(ACCT.'/checkout', acctCheckout())->assertRedirect();
    expect(Order::query()->count())->toBe(1);
});

test('stores with accounts switched off hide the login and account pages', function () {
    accountShop(['customer_accounts' => 'off']);

    $this->get(ACCT.'/account/login')->assertRedirect('/');
    $this->post(ACCT.'/account/register', ['name' => 'A B', 'email' => 'a@b.co', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])->assertNotFound();
    $this->get(ACCT.'/')->assertInertia(fn ($p) => $p->where('customer.accounts', 'off'));
});

test('the account pages are locked system pages the editor can restyle', function () {
    $store = accountShop();
    $owner = actingAsOwner($this, $store);

    $pages = Page::query()->whereIn('type', ['login', 'account'])->get();
    expect($pages)->toHaveCount(2);

    $this->get(route('online-store.editor', $pages->firstWhere('type', 'account')))->assertInertia(fn ($p) => $p
        ->where('samples.account.view', 'overview')
        ->where('samples.auth.mode', 'login'));
});

test('payment settings save the customer accounts choice', function () {
    $store = actingAsOwner($this);

    $this->patch(route('settings.payments.update'), ['cod_enabled' => true, 'cod_fee' => 0, 'customer_accounts' => 'required'])->assertSessionHasNoErrors();
    expect($store->refresh()->setting('customer_accounts'))->toBe('required');

    $this->patch(route('settings.payments.update'), ['cod_enabled' => true, 'cod_fee' => 0, 'customer_accounts' => 'weird'])->assertSessionHasErrors('customer_accounts');
});
