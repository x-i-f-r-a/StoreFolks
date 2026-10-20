<?php

use App\Mail\Platform\NewMerchantSignup;
use App\Mail\Store\NewOrderAlert;
use App\Mail\Store\OrderCancelled;
use App\Mail\Store\OrderConfirmation;
use App\Mail\Store\OrderRefunded;
use App\Mail\Store\OrderShipped;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\Mail;

// accountShop(), acctCheckout() and the ACCT host come from CustomerAccountsTest.php; makeProduct() and actingAsOwner() from Pest.php.

function shopOrder($test, array $checkout = []): Order
{
    $store = accountShop();
    $product = makeProduct($store, ['title' => 'Linen Shirt'], ['price' => 129900, 'inventory_quantity' => 9]);
    $test->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 2]);
    $test->post(ACCT.'/checkout', acctCheckout($checkout))->assertSessionHasNoErrors();

    return Order::query()->firstOrFail();
}

function adminOrder($store, array $data = []): Order
{
    $product = makeProduct($store, ['title' => 'Phone order item'], ['price' => 50000, 'inventory_quantity' => 9]);

    return app(OrderService::class)->create($store, array_merge([
        'items' => [['variant_id' => $product->variants->first()->id, 'quantity' => 1]],
        'email' => 'buyer@example.com',
        'payment_method' => 'cod',
        'shipping_address' => ['name' => 'Ravi', 'line1' => '1 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'],
    ], $data), null, 'admin');
}

test('an online order emails the shopper a confirmation and the merchant an alert', function () {
    Mail::fake();
    $order = shopOrder($this);

    Mail::assertQueued(OrderConfirmation::class, fn ($m) => $m->hasTo('asha@example.com') && $m->order->is($order));
    Mail::assertQueued(NewOrderAlert::class, fn ($m) => $m->hasTo($order->store->owner->email));
});

test('the merchant alert goes to the order notification address when one is set', function () {
    Mail::fake();
    $store = accountShop(['order_notification_email' => 'orders@acme.test']);
    $product = makeProduct($store, [], ['price' => 50000, 'inventory_quantity' => 3]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id, 'quantity' => 1]);
    $this->post(ACCT.'/checkout', acctCheckout());

    Mail::assertQueued(NewOrderAlert::class, fn ($m) => $m->hasTo('orders@acme.test'));
});

test('orders the merchant types in only email the customer when asked', function () {
    Mail::fake();
    $store = actingAsOwner($this);

    adminOrder($store);
    Mail::assertNothingQueued();

    adminOrder($store, ['notify_customer' => true]);
    Mail::assertQueued(OrderConfirmation::class, fn ($m) => $m->hasTo('buyer@example.com'));
    Mail::assertNotQueued(NewOrderAlert::class);
});

test('shipping, cancelling and refunding email the customer unless the merchant opts out', function () {
    Mail::fake();
    $store = actingAsOwner($this);
    $orders = app(OrderService::class);

    $shipped = adminOrder($store);
    $orders->fulfill($shipped, [['order_item_id' => $shipped->items[0]->id, 'quantity' => 1]], ['tracking_company' => 'Delhivery', 'tracking_number' => 'DL123', 'tracking_url' => 'https://track.example/DL123']);
    Mail::assertQueued(OrderShipped::class, fn ($m) => $m->hasTo('buyer@example.com') && $m->fulfillment->tracking_number === 'DL123');

    $quiet = adminOrder($store);
    $orders->fulfill($quiet, [['order_item_id' => $quiet->items[0]->id, 'quantity' => 1]], [], null, false);
    Mail::assertQueuedCount(1);

    $cancelled = adminOrder($store);
    $orders->cancel($cancelled, 'Out of stock');
    Mail::assertQueued(OrderCancelled::class, fn ($m) => $m->order->is($cancelled));

    $refunded = adminOrder($store, ['mark_paid' => true]);
    $orders->refund($refunded, 20000, [], false, 'Damaged box');
    Mail::assertQueued(OrderRefunded::class, fn ($m) => $m->refund->amount === 20000);

    $this->post(route('orders.cancel', adminOrder($store)), ['notify_customer' => false])->assertRedirect();
    Mail::assertQueued(OrderCancelled::class, 1);
});

test('order emails carry the store brand and never the platform name', function () {
    Mail::fake();
    $order = shopOrder($this, ['notes' => 'Please ring the bell']);

    $confirmation = (new OrderConfirmation($order))->render();
    expect($confirmation)
        ->toContain('Acme Threads')
        ->toContain('Linen Shirt')
        ->toContain('Order #'.$order->number)
        ->toContain('/orders/'.$order->public_token)
        ->toContain('12 MG Road')
        ->toContain('Cash on delivery')
        ->not->toContain(config('app.name'));

    $mail = new OrderConfirmation($order);
    expect($mail->hasFrom(config('mail.from.address'), 'Acme Threads'))->toBeTrue()
        ->and($mail->hasReplyTo($order->store->owner->email))->toBeTrue();

    expect((new NewOrderAlert($order))->render())->toContain('Please ring the bell')->toContain(route('orders.show', $order));
});

test('a new sign-up emails the super admins', function () {
    Mail::fake();
    config(['storefolks.admin_emails' => ['team@example.test']]);

    $this->post(route('register.store'), ['name' => 'Meera', 'email' => 'meera@example.com', 'password' => 'password', 'password_confirmation' => 'password']);

    Mail::assertQueued(NewMerchantSignup::class, fn ($m) => $m->hasTo('team@example.test') && $m->user->email === 'meera@example.com');
    expect((new NewMerchantSignup(User::query()->where('email', 'meera@example.com')->first()))->render())->toContain('meera@example.com');
});

test('no super admin address means no sign-up alert', function () {
    Mail::fake();
    config(['storefolks.admin_emails' => []]);

    $this->post(route('register.store'), ['name' => 'Meera', 'email' => 'meera@example.com', 'password' => 'password', 'password_confirmation' => 'password']);

    Mail::assertNotQueued(NewMerchantSignup::class);
});
