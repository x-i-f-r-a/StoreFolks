<?php

use App\Models\Order;
use App\Models\Store;
use App\Payments\PaymentFlow;
use App\Platform\Apps\AppInstaller;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Http;

const PAY_HOST = 'http://acme.shops.test';

function payShop(): Store
{
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme Threads', 'state' => 'Karnataka']);
    app(StorefrontProvisioner::class)->ensure($store);
    app(CurrentStore::class)->set($store);

    return $store;
}

function enableRazorpay(Store $store): void
{
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'razorpay');
    $apps->saveSettings($store, 'razorpay', ['key_id' => 'rzp_test_abc', 'key_secret' => 'secret', 'webhook_secret' => 'whsec']);
}

function enableCashfree(Store $store): void
{
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'cashfree');
    $apps->saveSettings($store, 'cashfree', ['mode' => 'test', 'client_id' => 'cf_id', 'client_secret' => 'cf_secret']);
}

function payOrder($test, string $method, int $stock = 5): Order
{
    $store = Store::query()->first();
    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => $stock])->variants[0];
    $test->post(PAY_HOST.'/cart/add', ['variant_id' => $variant->id, 'quantity' => 1]);
    $test->post(PAY_HOST.'/checkout', [
        'name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'asha@example.com', 'line1' => '12 MG Road',
        'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'payment_method' => $method,
    ]);

    return Order::query()->latest('id')->firstOrFail();
}

test('a gateway is offered only while its app is on and has keys', function () {
    $store = payShop();
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->where('context.paymentMethods.0.id', 'cod')->has('context.paymentMethods', 1));

    app(AppInstaller::class)->enable($store, 'razorpay');
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->has('context.paymentMethods', 1));

    enableRazorpay($store);
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->where('context.paymentMethods.0.id', 'razorpay')->where('context.paymentMethods.1.id', 'cod'));

    app(AppInstaller::class)->disable($store, 'razorpay');
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->has('context.paymentMethods', 1));
});

test('razorpay: checkout sends the shopper to the payment page and the return settles the order', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['id' => 'plink_1', 'status' => 'paid', 'payments' => [['payment_id' => 'pay_9']]]),
    ]);

    $placed = payOrder($this, 'razorpay', stock: 5);
    $order = Order::query()->first();

    expect($order->payment_reference)->toBe('plink_1')->and($order->payment_status)->toBe('pending')
        ->and($order->items()->first()->variant->fresh()->inventory_quantity)->toBe(4);

    $this->get(PAY_HOST.'/payments/return/'.$order->public_token)->assertRedirect('/orders/'.$order->public_token);

    $order->refresh();
    expect($order->payment_status)->toBe('paid')->and($order->payment_txn)->toBe('pay_9');
    Http::assertSent(fn ($r) => $r->url() === 'https://api.razorpay.com/v1/payment_links' && $r['amount'] === $placed->total && str_contains($r['callback_url'], '/payments/return/'));
});

test('the return page does not mark an unpaid order as paid', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['id' => 'plink_1', 'status' => 'created']),
    ]);
    payOrder($this, 'razorpay');
    $order = Order::query()->first();

    $this->get(PAY_HOST.'/payments/return/'.$order->public_token.'?razorpay_payment_link_status=paid');

    expect($order->refresh()->payment_status)->toBe('pending');
});

test('razorpay webhooks need a valid signature', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['status' => 'paid', 'payments' => [['payment_id' => 'pay_9']]]),
    ]);
    payOrder($this, 'razorpay');
    $order = Order::query()->first();
    $body = json_encode(['event' => 'payment_link.paid', 'payload' => ['payment_link' => ['entity' => ['id' => 'plink_1']]]]);

    $this->call('POST', '/internal/payments/razorpay/acme', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'forged'], $body)->assertStatus(400);
    expect($order->refresh()->payment_status)->toBe('pending');

    $this->call('POST', '/internal/payments/razorpay/acme', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'whsec')], $body)->assertOk();
    expect($order->refresh()->payment_status)->toBe('paid');
});

test('cashfree: creates an order, settles on status and verifies its webhook signature', function () {
    $store = payShop();
    enableCashfree($store);
    Http::fake([
        'sandbox.cashfree.com/pg/orders' => Http::response(['payment_session_id' => 'session_xyz']),
        'sandbox.cashfree.com/pg/orders/*' => Http::response(['order_status' => 'PAID']),
    ]);

    payOrder($this, 'cashfree');
    $order = Order::query()->first();

    expect($order->payment_reference)->toBe("sf{$store->id}-{$order->number}");
    Http::assertSent(fn ($r) => $r->url() === 'https://sandbox.cashfree.com/pg/orders' && $r['order_amount'] == $order->total / 100 && $r->hasHeader('x-client-secret', 'cf_secret'));

    $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => $order->payment_reference]]]);
    $ts = '1700000000';
    $sign = base64_encode(hash_hmac('sha256', $ts.$body, 'cf_secret', true));

    $this->call('POST', '/internal/payments/cashfree/acme', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => 'bad', 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts], $body)->assertStatus(400);
    $this->call('POST', '/internal/payments/cashfree/acme', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => $sign, 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts], $body)->assertOk();

    expect($order->refresh()->payment_status)->toBe('paid');
});

test('a payment page that cannot be reached cancels the order, restores stock and keeps the cart', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'down']], 500)]);

    $variant = makeProduct($store, ['slug' => 'p1', 'gst_rate' => 0], ['price' => 100000, 'inventory_quantity' => 5])->variants[0];
    $this->post(PAY_HOST.'/cart/add', ['variant_id' => $variant->id]);
    $this->post(PAY_HOST.'/checkout', [
        'name' => 'Asha Rao', 'phone' => '9876543210', 'email' => 'asha@example.com', 'line1' => '12 MG Road',
        'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'payment_method' => 'razorpay',
    ])->assertSessionHasErrors('cart');

    expect(Order::query()->first()->status)->toBe('cancelled')->and($variant->fresh()->inventory_quantity)->toBe(5);
    $this->get(PAY_HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.count', 1));
});

test('a refund goes to the provider first and is not recorded if the provider refuses', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['status' => 'paid', 'payments' => [['payment_id' => 'pay_9']]]),
    ]);
    payOrder($this, 'razorpay');
    $order = Order::query()->first();
    app(PaymentFlow::class)->settle($order, $store);

    Http::fake(['api.razorpay.com/v1/payments/pay_9/refund' => Http::sequence()->push(['error' => ['description' => 'no']], 400)->push(['id' => 'rfnd_1'])]);
    expect(fn () => app(\App\Services\OrderService::class)->refund($order->refresh(), 50000))->toThrow(\Illuminate\Validation\ValidationException::class);
    expect($order->refresh()->refunded_total)->toBe(0);

    app(\App\Services\OrderService::class)->refund($order->refresh(), 50000);

    expect($order->refresh()->refunded_total)->toBe(50000);
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payments/pay_9/refund') && $r['amount'] === 50000);
});

test('unpaid online orders expire, return their stock, and paid ones are left alone', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['status' => 'created']),
    ]);
    $order = payOrder($this, 'razorpay', stock: 5);
    $variant = $order->items()->first()->variant;

    expect(app(PaymentFlow::class)->expireUnpaid())->toBe(0);

    $order->update(['placed_at' => now()->subHours(3)]);
    expect(app(PaymentFlow::class)->expireUnpaid())->toBe(1)
        ->and($order->refresh()->status)->toBe('cancelled')
        ->and($variant->fresh()->inventory_quantity)->toBe(5);
});

test('a late payment found when an order is about to expire keeps the order', function () {
    $store = payShop();
    enableRazorpay($store);
    Http::fake([
        'api.razorpay.com/v1/payment_links' => Http::response(['id' => 'plink_1', 'short_url' => 'https://rzp.io/i/abc']),
        'api.razorpay.com/v1/payment_links/plink_1' => Http::response(['status' => 'paid', 'payments' => [['payment_id' => 'pay_9']]]),
    ]);
    $order = payOrder($this, 'razorpay');
    $order->update(['placed_at' => now()->subHours(3)]);

    expect(app(PaymentFlow::class)->expireUnpaid())->toBe(0)->and($order->refresh()->payment_status)->toBe('paid')->and($order->status)->not->toBe('cancelled');
});

function enablePay(Store $store, string $kyc = 'MIN_KYC_APPROVED'): void
{
    config(['storefolks.pay.partner_api_key' => 'partner_key']);
    app(AppInstaller::class)->enable($store, 'storefolks-pay');
    \App\Apps\StorefolksPay\Models\PayAccount::create(['merchant_id' => 'sf-'.$store->id.'-abc123', 'kyc_status' => $kyc]);
}

test('storefolks pay is offered only after cashfree approves the store', function () {
    $store = payShop();
    config(['storefolks.pay.partner_api_key' => 'partner_key']);
    app(AppInstaller::class)->enable($store, 'storefolks-pay');

    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->has('context.paymentMethods', 1));

    \App\Apps\StorefolksPay\Models\PayAccount::create(['merchant_id' => 'sf-1-abc', 'kyc_status' => 'MIN_KYC_SUBMITTED']);
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->has('context.paymentMethods', 1));

    \App\Apps\StorefolksPay\Models\PayAccount::query()->update(['kyc_status' => 'MIN_KYC_APPROVED']);
    $this->get(PAY_HOST.'/checkout')->assertInertia(fn ($p) => $p->where('context.paymentMethods.0.id', 'storefolks_pay'));
});

test('storefolks pay payments are made as the stores sub-merchant with the partner key', function () {
    $store = payShop();
    enablePay($store);
    Http::fake(['sandbox.cashfree.com/pg/orders' => Http::response(['payment_session_id' => 's1'])]);

    payOrder($this, 'storefolks_pay');

    Http::assertSent(fn ($r) => $r->url() === 'https://sandbox.cashfree.com/pg/orders'
        && $r->hasHeader('x-partner-apikey', 'partner_key')
        && $r->hasHeader('x-partner-merchantid', 'sf-'.$store->id.'-abc123')
        && ! $r->hasHeader('x-client-secret'));
});

test('a store creates its sub-merchant with its details, and only the id and status are kept', function () {
    $store = payShop();
    config(['storefolks.pay.partner_api_key' => 'partner_key']);
    app(AppInstaller::class)->enable($store, 'storefolks-pay');
    Http::fake(['api-sandbox.cashfree.com/partners/merchants' => Http::response(['onboarding_status' => 'Created', 'product_status' => [['product_name' => 'PG', 'product_min_kyc_status' => 'MIN_KYC_PENDING']]])]);

    $this->actingAs($store->owner)->post('http://localhost/pay', [
        'email' => 'owner@acme.test', 'phone' => '9876543210', 'legal_name' => 'Acme Threads', 'business_type' => 'Proprietorship',
        'pan' => 'ABCDE1234F', 'address' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001',
        'account_number' => '123456789012', 'ifsc' => 'HDFC0001234', 'signatory' => 'Asha Rao', 'signatory_pan' => 'ABCDE1234F', 'agree' => true,
    ])->assertSessionHasNoErrors();

    $account = \App\Apps\StorefolksPay\Models\PayAccount::query()->first();
    expect($account->merchant_id)->toStartWith('sf-'.$store->id.'-')->and($account->stage())->toBe('kyc');
    expect(array_keys($account->getAttributes()))->not->toContain('pan', 'account_number', 'ifsc');

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/partners/merchants')
        && $r->hasHeader('x-partner-apikey', 'partner_key')
        && $r['business_details']['business_pan'] === 'ABCDE1234F'
        && $r['bank_account_details']['bank_ifsc'] === 'HDFC0001234');
});

test('sub-merchant details are validated before anything is sent to cashfree', function () {
    $store = payShop();
    config(['storefolks.pay.partner_api_key' => 'partner_key']);
    app(AppInstaller::class)->enable($store, 'storefolks-pay');
    Http::fake();

    $this->actingAs($store->owner)->post('http://localhost/pay', ['pan' => 'bad', 'ifsc' => 'x', 'agree' => false])->assertSessionHasErrors(['pan', 'ifsc', 'agree', 'legal_name']);

    Http::assertNothingSent();
});

test('the partner webhook rejects a bad signature and settles a paid order for the right store', function () {
    $store = payShop();
    enablePay($store);
    Http::fake([
        'sandbox.cashfree.com/pg/orders' => Http::response(['payment_session_id' => 's1']),
        'sandbox.cashfree.com/pg/orders/*' => Http::response(['order_status' => 'PAID']),
    ]);
    payOrder($this, 'storefolks_pay');
    $order = Order::query()->first();
    $body = json_encode(['type' => 'PAYMENT_SUCCESS_WEBHOOK', 'data' => ['order' => ['order_id' => $order->payment_reference]]]);
    $ts = '1700000000';
    $sign = base64_encode(hash_hmac('sha256', $ts.$body, 'partner_key', true));
    $headers = fn ($sig) => ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => $sig, 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts];

    $this->call('POST', '/internal/pay/webhook', [], [], [], $headers('forged'), $body)->assertStatus(400);
    expect($order->refresh()->payment_status)->toBe('pending');

    $this->call('POST', '/internal/pay/webhook', [], [], [], $headers($sign), $body)->assertOk();
    expect($order->refresh()->payment_status)->toBe('paid');
});

test('onboarding webhooks update the stores status', function () {
    $store = payShop();
    enablePay($store, 'MIN_KYC_PENDING');
    $account = \App\Apps\StorefolksPay\Models\PayAccount::query()->first();
    $body = json_encode(['type' => 'MERCHANT_ONBOARDING_STATUS', 'data' => ['merchant_id' => $account->merchant_id, 'onboarding_status' => 'ACTIVE']]);
    $ts = '1700000000';
    $sign = base64_encode(hash_hmac('sha256', $ts.'.'.$body, 'partner_key', true));

    $this->call('POST', '/internal/pay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_WEBHOOK_SIGNATURE' => $sign, 'HTTP_X_WEBHOOK_TIMESTAMP' => $ts], $body)->assertOk();

    expect($account->refresh()->canTakePayments())->toBeTrue()->and($account->stage())->toBe('active');
});
