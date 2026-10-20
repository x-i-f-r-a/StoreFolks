<?php

use App\Apps\Returns\Models\ReturnRequest;
use App\Apps\Returns\ReturnService;
use App\Mail\Store\StoreMessage;
use App\Models\Order;
use App\Platform\Apps\AppInstaller;
use App\Services\OrderService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

// accountShop(), ACCT and makeProduct() come from CustomerAccountsTest.php and Pest.php; shippedOrder() from ReviewsTest.php.

function returnShop(): array
{
    $store = accountShop();
    $product = makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'linen-shirt'], ['price' => 100000, 'inventory_quantity' => 9]);
    $order = shippedOrder($store, $product);
    app(OrderService::class)->markPaid($order);

    return [$store, $order->refresh()];
}

function askReturn($test, Order $order, array $over = [])
{
    return $test->post(ACCT.'/returns/'.$order->public_token, array_merge([
        'kind' => 'refund', 'reason' => 'damaged', 'details' => 'Cracked',
        'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 1]],
    ], $over));
}

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

test('a shipped order shows the return link and the page lists what can come back', function () {
    [, $order] = returnShop();

    $this->get(ACCT.'/orders/'.$order->public_token)->assertInertia(fn ($p) => $p->where('context.order.links.0.href', '/returns/'.$order->public_token));
    $this->get(ACCT.'/returns/'.$order->public_token)->assertOk()->assertInertia(fn ($p) => $p
        ->component('returns')->where('returns.refusal', null)->where('returns.items.0.max', 1)->where('returns.kinds', ['refund', 'replacement']));
});

test('a request is saved, noted on the order and the customer is emailed', function () {
    Mail::fake();
    [, $order] = returnShop();

    askReturn($this, $order)->assertSessionHasNoErrors();

    $request = ReturnRequest::query()->firstOrFail();
    expect($request->status)->toBe('requested')->and($request->kind)->toBe('refund')->and($order->events()->where('type', 'return')->count())->toBe(1);
    Mail::assertQueued(StoreMessage::class, fn ($m) => $m->hasTo('buyer@example.com'));
});

test('only one request can be open, and quantities and reasons are checked', function () {
    [, $order] = returnShop();

    askReturn($this, $order, ['items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 5]]])->assertSessionHasErrors('items.0.quantity');
    askReturn($this, $order, ['reason' => 'bogus'])->assertSessionHasErrors('reason');
    askReturn($this, $order)->assertSessionHasNoErrors();
    askReturn($this, $order)->assertSessionHasErrors('order');
});

test('an order that has not shipped cannot be returned', function () {
    $store = accountShop();
    $product = makeProduct($store, ['slug' => 'linen-shirt'], ['price' => 100000, 'inventory_quantity' => 9]);
    $order = app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->variants->first()->id, 'quantity' => 1]], 'email' => 'b@example.com', 'payment_method' => 'cod',
        'shipping_address' => ['name' => 'R', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, 'admin');

    expect(app(ReturnService::class)->refusal($order))->toContain('shipped');
    $this->get(ACCT.'/returns/'.$order->public_token)->assertInertia(fn ($p) => $p->where('returns.refusal', fn ($r) => str_contains($r, 'shipped')));
});

test('the window closes after the days the merchant set', function () {
    [$store, $order] = returnShop();
    $order->fulfillments()->update(['shipped_at' => now()->subDays(10), 'delivered_at' => null]);

    expect(app(ReturnService::class)->refusal($order->refresh()))->toContain('7-day');

    app(AppInstaller::class)->saveSettings($store, 'returns', ['window_days' => '30']);
    expect(app(ReturnService::class)->refusal($order->refresh()))->toBeNull();
});

test('a link with a wrong token is not found', function () {
    $this->get(ACCT.'/returns/'.str_repeat('a', 40))->assertNotFound();
});

test('approving then receiving then completing a refund sends the money and restocks', function () {
    Mail::fake();
    [, $order] = returnShop();
    $service = app(ReturnService::class);
    $request = $service->request($order, ['kind' => 'refund', 'reason' => 'damaged', 'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 1]]]);

    $service->decide($request, true, 'Send to our Pune warehouse');
    $service->received($request->refresh());
    $service->complete($request->refresh(), restock: true);

    $order->refresh();
    expect($request->refresh()->status)->toBe('completed')->and($request->refund_id)->not->toBeNull()
        ->and($order->payment_status)->toBe('refunded')->and($order->refunded_total)->toBe($order->total);
    Mail::assertQueued(StoreMessage::class, 3);
});

test('a declined request ends there and cannot be completed', function () {
    [, $order] = returnShop();
    $service = app(ReturnService::class);
    $request = $service->request($order, ['kind' => 'refund', 'reason' => 'changed_mind', 'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 1]]]);

    $service->decide($request, false, 'Outside our policy');

    expect($request->refresh()->status)->toBe('rejected');
    expect(fn () => $service->complete($request, restock: false))->toThrow(ValidationException::class);
    expect($service->refusal($order->refresh()))->toBeNull(); // the shopper may ask again
});

test('a replacement closes with a reference and leaves the order money alone', function () {
    [, $order] = returnShop();
    $service = app(ReturnService::class);
    $request = $service->request($order, ['kind' => 'replacement', 'reason' => 'wrong_item', 'items' => [['order_item_id' => $order->items->first()->id, 'quantity' => 1]]]);

    $service->decide($request, true, null);
    $service->complete($request->refresh(), restock: false, ref: 'AWB123');

    expect($request->refresh()->replacement_ref)->toBe('AWB123')->and($order->refresh()->refunded_total)->toBe(0);
    // The replaced unit is spoken for, so the shopper cannot ask again for the same item.
    expect($service->returnable($order))->toBe([]);
});

test('a shopper can withdraw a request that is still waiting', function () {
    [, $order] = returnShop();
    askReturn($this, $order);
    $request = ReturnRequest::query()->firstOrFail();

    $this->post(ACCT.'/returns/'.$order->public_token.'/'.$request->id.'/cancel')->assertSessionHasNoErrors();

    expect($request->refresh()->status)->toBe('cancelled');
});

test('turning the app off hides the link and the page', function () {
    [$store, $order] = returnShop();
    app(AppInstaller::class)->disable($store, 'returns');

    $this->get(ACCT.'/orders/'.$order->public_token)->assertInertia(fn ($p) => $p->where('context.order.links', []));
    $this->get(ACCT.'/returns/'.$order->public_token)->assertNotFound();
});
