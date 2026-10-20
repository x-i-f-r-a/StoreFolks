<?php

use App\Billing\Billing;
use App\Models\BillingPlanId;
use App\Models\Store;
use App\Models\StoreSubscription;
use Illuminate\Support\Facades\Http;

const BILLING_SECRET = 'whsec_billing';

function billingOn(): void
{
    config(['storefolks.billing.razorpay' => ['key_id' => 'rzp_test_plat', 'key_secret' => 'secret', 'webhook_secret' => BILLING_SECRET]]);
}

function billingHook($test, string $event, array $entity, ?string $secret = BILLING_SECRET)
{
    $body = json_encode(['event' => $event, 'payload' => ['subscription' => ['entity' => $entity]]]);

    return $test->call('POST', '/internal/billing/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $secret ? hash_hmac('sha256', $body, $secret) : 'forged'], $body);
}

function fakeRazorpayBilling(): void
{
    Http::fake([
        'api.razorpay.com/v1/plans' => Http::response(['id' => 'plan_abc']),
        'api.razorpay.com/v1/subscriptions' => Http::response(['id' => 'sub_123', 'short_url' => 'https://rzp.io/i/sub123']),
        'api.razorpay.com/v1/subscriptions/sub_123/cancel' => Http::response(['id' => 'sub_123', 'status' => 'active']),
        'api.razorpay.com/v1/subscriptions/sub_123' => Http::response(['id' => 'sub_123', 'status' => 'active', 'current_end' => now()->addMonth()->timestamp]),
    ]);
}

test('a store starts on a free trial the first time its billing is looked at', function () {
    $store = actingAsOwner($this);

    $this->get(route('settings.billing'))->assertInertia(fn ($p) => $p
        ->component('settings/billing')->where('subscription.status', 'trialing')->where('subscription.trialDaysLeft', 14)->where('available', false)->has('plans', 3));

    expect(StoreSubscription::query()->count())->toBe(1);
    $this->get(route('settings.billing'));
    expect(StoreSubscription::query()->count())->toBe(1);
});

test('plan prices come from one place and GST is added when charging', function () {
    $plans = Billing::plans();

    expect($plans['starter']['monthly'])->toBe(49900)->and($plans['starter']['chargeMonthly'])->toBe(58882)->and($plans['starter']['yearly'])->toBe(499000)->and($plans['starter']['chargeYearly'])->toBe(588820);
});

test('choosing a plan creates the Razorpay plan once, starts the subscription and sends the merchant to Razorpay', function () {
    billingOn();
    fakeRazorpayBilling();
    $store = actingAsOwner($this);

    $this->post(route('settings.billing.subscribe'), ['plan' => 'growth', 'period' => 'monthly'])->assertRedirect('https://rzp.io/i/sub123');

    $s = StoreSubscription::query()->first();
    expect($s->status)->toBe('pending')->and($s->plan)->toBe('growth')->and($s->razorpay_subscription_id)->toBe('sub_123')->and(BillingPlanId::query()->where('key', 'growth.monthly.117882')->exists())->toBeTrue();

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v1/plans') && $r['item']['amount'] === 117882 && $r['period'] === 'monthly');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v1/subscriptions') && $r['plan_id'] === 'plan_abc' && $r['notes']['store_id'] === (string) $store->id);

    $this->post(route('settings.billing.subscribe'), ['plan' => 'growth', 'period' => 'monthly']);
    Http::assertSentCount(3); // the plan was not created a second time
});

test('a bad plan or a platform without Razorpay keys is refused with a plain message', function () {
    actingAsOwner($this);

    $this->post(route('settings.billing.subscribe'), ['plan' => 'gold', 'period' => 'monthly'])->assertSessionHasErrors('plan');
    $this->post(route('settings.billing.subscribe'), ['plan' => 'starter', 'period' => 'monthly'])->assertSessionHasErrors(['plan' => 'Billing is not switched on for this platform yet.']);
    expect(StoreSubscription::query()->where('status', 'pending')->count())->toBe(0);
});

test('Razorpay webhooks activate, renew and end the plan, and a forged one does nothing', function () {
    billingOn();
    fakeRazorpayBilling();
    $store = actingAsOwner($this);
    $this->post(route('settings.billing.subscribe'), ['plan' => 'starter', 'period' => 'yearly']);
    $end = now()->addYear()->timestamp;

    billingHook($this, 'subscription.activated', ['id' => 'sub_123', 'status' => 'active', 'current_end' => $end], secret: null)->assertStatus(400);
    expect(StoreSubscription::query()->first()->status)->toBe('pending');

    billingHook($this, 'subscription.authenticated', ['id' => 'sub_123', 'status' => 'authenticated', 'current_end' => $end])->assertOk();
    expect(StoreSubscription::query()->first()->status)->toBe('pending');

    billingHook($this, 'subscription.activated', ['id' => 'sub_123', 'status' => 'active', 'current_end' => $end])->assertOk();
    $s = StoreSubscription::query()->first();
    expect($s->status)->toBe('active')->and($s->current_period_end->timestamp)->toBe($end);

    billingHook($this, 'subscription.halted', ['id' => 'sub_123', 'status' => 'halted'])->assertOk();
    expect(StoreSubscription::query()->first()->status)->toBe('past_due');

    billingHook($this, 'subscription.charged', ['id' => 'sub_123', 'status' => 'active', 'current_end' => $end])->assertOk();
    expect(StoreSubscription::query()->first()->status)->toBe('active');

    billingHook($this, 'subscription.completed', ['id' => 'sub_123', 'status' => 'completed'])->assertOk();
    expect(StoreSubscription::query()->first()->status)->toBe('expired');
});

test('a webhook for a subscription we lost track of finds the store by its notes', function () {
    billingOn();
    $store = Store::factory()->create();

    billingHook($this, 'subscription.activated', ['id' => 'sub_orphan', 'status' => 'active', 'current_end' => now()->addMonth()->timestamp, 'notes' => ['store_id' => (string) $store->id, 'plan' => 'pro', 'period' => 'monthly']])->assertOk();

    $s = StoreSubscription::query()->withoutGlobalScopes()->where('store_id', $store->id)->first();
    expect($s->status)->toBe('active')->and($s->plan)->toBe('pro')->and($s->razorpay_subscription_id)->toBe('sub_orphan');
});

test('cancelling keeps the plan until the end of the paid period', function () {
    billingOn();
    fakeRazorpayBilling();
    actingAsOwner($this);
    $this->post(route('settings.billing.subscribe'), ['plan' => 'starter', 'period' => 'monthly']);
    billingHook($this, 'subscription.activated', ['id' => 'sub_123', 'status' => 'active', 'current_end' => now()->addMonth()->timestamp]);

    // Switching while paid is refused.
    $this->post(route('settings.billing.subscribe'), ['plan' => 'pro', 'period' => 'monthly'])->assertSessionHasErrors('plan');

    $this->post(route('settings.billing.cancel'))->assertSessionHasNoErrors();
    $s = StoreSubscription::query()->first();
    expect($s->status)->toBe('active')->and($s->cancel_at_period_end)->toBeTrue();
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/subscriptions/sub_123/cancel') && $r['cancel_at_cycle_end'] === 1);

    app(Billing::class)->inGoodStanding($s);
    billingHook($this, 'subscription.cancelled', ['id' => 'sub_123', 'status' => 'cancelled', 'current_end' => now()->addDays(3)->timestamp]);
    expect(app(Billing::class)->inGoodStanding($s->fresh()))->toBeTrue();
    $s->update(['current_period_end' => now()->subDay()]);
    expect(app(Billing::class)->inGoodStanding($s->fresh()))->toBeFalse();
});

test('checking the status asks Razorpay and updates the record', function () {
    billingOn();
    fakeRazorpayBilling();
    actingAsOwner($this);
    $this->post(route('settings.billing.subscribe'), ['plan' => 'starter', 'period' => 'monthly']);

    $this->post(route('settings.billing.refresh'))->assertSessionHasNoErrors();

    expect(StoreSubscription::query()->first()->status)->toBe('active');
});

test('nobody is blocked unless billing is enforced, and then only after the trial and grace days', function () {
    $store = Store::factory()->create();
    $billing = app(Billing::class);
    $s = $billing->subscription($store);

    expect($billing->blocked($store))->toBeFalse();

    config(['storefolks.billing.enforce' => true]);
    expect($billing->blocked($store))->toBeFalse();

    $s->update(['trial_ends_at' => now()->subDays(3)]);
    expect($billing->inGoodStanding($s->fresh()))->toBeFalse()->and($billing->blocked($store))->toBeFalse();

    $s->update(['trial_ends_at' => now()->subDays(8)]);
    expect($billing->blocked($store))->toBeTrue();

    $s->update(['status' => 'active', 'current_period_end' => now()->addDays(10)]);
    expect($billing->blocked($store))->toBeFalse();
});

test('a blocked store takes no new orders', function () {
    config(['storefolks.billing.enforce' => true]);
    $store = Store::factory()->create(['slug' => 'acme', 'state' => 'Karnataka']);
    app(App\Storefront\StorefrontProvisioner::class)->ensure($store);
    app(App\Support\CurrentStore::class)->set($store);
    app(Billing::class)->subscription($store)->update(['trial_ends_at' => now()->subDays(30)]);
    $variant = makeProduct($store, ['slug' => 'shirt', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 5])->variants->first();

    $this->post('http://acme.shops.test/cart/add', ['variant_id' => $variant->id]);
    $this->post('http://acme.shops.test/checkout', ['name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'a@example.com', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001', 'payment_method' => 'cod'])->assertSessionHasErrors('cart');

    expect(App\Models\Order::query()->count())->toBe(0);
});

test('the plan status is shared to the dashboard for the banner', function () {
    actingAsOwner($this);

    $this->get(route('dashboard'))->assertInertia(fn ($p) => $p->where('billing.status', 'trialing')->where('billing.goodStanding', true));
});

test('the home page shows the same plan prices the billing screen charges', function () {
    $this->get('http://localhost/')->assertInertia(fn ($p) => $p
        ->component('welcome')->where('plans.0.key', 'starter')->where('plans.0.monthly', 49900)->where('plans.1.popular', true)->where('trialDays', 14)->where('gst', 18)->has('plans', 3));
});

test('limits follow the plan, the trial gets the growth limits, and usage is counted', function () {
    $store = actingAsOwner($this);
    makeProduct($store, ['slug' => 'a'])->variants;
    makeProduct($store, ['slug' => 'b']);
    $billing = app(Billing::class);

    expect($billing->limits($store)['products'])->toBe(1000)->and($billing->usage($store)['products'])->toBe(2)->and($billing->usage($store)['orders'])->toBe(0);

    $s = $billing->subscription($store);
    $s->update(['status' => 'active', 'plan' => 'starter', 'current_period_end' => now()->addMonth()]);
    expect($billing->limits($store)['products'])->toBe(100);

    $s->update(['status' => 'cancelled', 'current_period_end' => now()->subDay()]);
    expect($billing->limits($store)['domains'])->toBe(1);
});

test('limits are only enforced when billing is, and only for products and domains', function () {
    $store = actingAsOwner($this);
    $billing = app(Billing::class);
    $billing->subscription($store)->update(['status' => 'active', 'plan' => 'starter', 'current_period_end' => now()->addMonth()]);
    config(['storefolks.billing.plans.starter.limits.products' => 1]);
    makeProduct($store, ['slug' => 'a']);

    expect($billing->refusal($store, 'products'))->toBeNull();

    config(['storefolks.billing.enforce' => true]);
    expect($billing->refusal($store, 'products'))->toContain('includes 1 products')->and($billing->refusal($store, 'orders'))->toBeNull();

    $this->post(route('products.store'), ['title' => 'Another', 'status' => 'active', 'gst_rate' => 12, 'variants' => [['price' => 10000, 'track_inventory' => false]], 'options' => []])->assertSessionHasErrors('title');
    expect(App\Models\Product::query()->count())->toBe(1);
});

test('the billing screen and the home page carry the limits', function () {
    actingAsOwner($this);

    $this->get(route('settings.billing'))->assertInertia(fn ($p) => $p->where('limits.products', 1000)->where('usage.products', 0)->where('plans.0.limits.domains', 1));
    $this->get('http://localhost/')->assertInertia(fn ($p) => $p->where('plans.1.limits.orders', 1000));
});
