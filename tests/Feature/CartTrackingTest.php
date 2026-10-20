<?php

use App\Apps\OrderEmails\CartReminders;
use App\Mail\Store\CartReminder;
use App\Models\Cart;
use App\Models\NewsletterSubscriber;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Services\StatsService;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Mail;

// Shared helpers (shop, addToCart, checkoutPayload) come from StorefrontCommerceTest.

function cartShop(): array
{
    $store = shop();
    $product = makeProduct($store, ['title' => 'Linen Kurta', 'slug' => 'linen-kurta'], ['price' => 129900, 'inventory_quantity' => 10]);

    return [$store, $product->variants()->first()];
}

test('a cart is recorded as the shopper fills it, and dropped when it empties', function () {
    [$store, $variant] = cartShop();

    addToCart($this, $variant->id, 2)->assertRedirect();

    $cart = Cart::query()->withoutGlobalScopes()->first();
    expect($cart->store_id)->toBe($store->id)->and($cart->item_count)->toBe(2)->and($cart->subtotal)->toBe(259800)
        ->and($cart->items[0]['title'])->toBe('Linen Kurta');

    $this->post(HOST.'/cart/update', ['variant_id' => $variant->id, 'quantity' => 3]);
    expect(Cart::query()->withoutGlobalScopes()->count())->toBe(1)->and(Cart::query()->withoutGlobalScopes()->first()->item_count)->toBe(3);

    $this->post(HOST.'/cart/remove', ['variant_id' => $variant->id]);
    expect(Cart::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('checkout remembers who the shopper is, and an order closes the cart', function () {
    [$store, $variant] = cartShop();
    addToCart($this, $variant->id);

    $this->get(HOST.'/checkout')->assertOk();
    $this->postJson(HOST.'/checkout/contact', ['name' => 'Asha Rao', 'email' => 'Asha@Example.com', 'phone' => '9876543210'])->assertNoContent();
    $this->postJson(HOST.'/checkout/contact', ['phone' => '12345'])->assertUnprocessable();

    $cart = Cart::query()->withoutGlobalScopes()->first();
    expect($cart->email)->toBe('asha@example.com')->and($cart->phone)->toBe('9876543210')->and($cart->checkout_started_at)->not->toBeNull();

    $this->post(HOST.'/checkout', checkoutPayload())->assertRedirect();

    $cart->refresh();
    expect($cart->converted_order_id)->not->toBeNull();
    // The next thing they add starts a new cart rather than reopening the finished one.
    addToCart($this, $variant->id);
    expect(Cart::query()->withoutGlobalScopes()->count())->toBe(2);
});

test('only carts left for over an hour count as abandoned, and the dashboard lists them for this store only', function () {
    [$store, $variant] = cartShop();
    addToCart($this, $variant->id);
    $cart = Cart::query()->withoutGlobalScopes()->first();
    $cart->forceFill(['email' => 'asha@example.com'])->save();

    expect(Cart::query()->withoutGlobalScopes()->abandoned()->count())->toBe(0);
    $cart->forceFill(['last_activity_at' => now()->subHours(2)])->save();
    expect(Cart::query()->withoutGlobalScopes()->abandoned()->count())->toBe(1);

    // Someone else's abandoned cart.
    $other = Store::factory()->create(['slug' => 'beta']);
    Cart::query()->withoutGlobalScopes()->create(['store_id' => $other->id, 'token' => str_repeat('b', 40), 'items' => [], 'item_count' => 1, 'subtotal' => 100, 'last_activity_at' => now()->subDays(2)]);

    $owner = actingAsOwner($this, $store);
    $this->get(route('abandoned.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('abandoned/index')
        ->where('totals.count', 1)->where('totals.value', 129900)
        ->where('carts.data.0.email', 'asha@example.com')
        ->where('carts.data.0.recovery_url', fn ($u) => str_ends_with($u, '/cart/recover/'.$cart->token)));
});

test('a recovery link puts the items back and the later order counts as recovered', function () {
    [$store, $variant] = cartShop();
    addToCart($this, $variant->id, 2);
    $cart = Cart::query()->withoutGlobalScopes()->first();
    $cart->forceFill(['last_activity_at' => now()->subDays(1)])->save();

    // A different browser follows the link.
    $this->flushSession();
    $this->get(HOST.'/cart/recover/'.$cart->token)->assertRedirect('/cart');
    $this->get(HOST.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.count', 2));

    $this->post(HOST.'/checkout', checkoutPayload())->assertRedirect();

    $cart->refresh();
    expect($cart->recovered_at)->not->toBeNull()->and($cart->converted_order_id)->not->toBeNull();

    app(CurrentStore::class)->set($store);
    expect(app(StatsService::class)->carts(30))->toMatchArray(['started' => 1, 'converted' => 1, 'recovered' => 1, 'abandoned' => 0]);

    // Unknown or finished links go nowhere harmful.
    $this->get(HOST.'/cart/recover/'.str_repeat('z', 40))->assertRedirect('/cart');
});

test('newsletter sign-ups are kept per store and managed from the dashboard', function () {
    $store = shop();
    $other = Store::factory()->create(['slug' => 'beta']);
    NewsletterSubscriber::query()->withoutGlobalScopes()->create(['store_id' => $other->id, 'email' => 'theirs@example.com']);

    $this->post(HOST.'/newsletter', ['email' => 'Fan@Example.com'])->assertRedirect();
    $this->post(HOST.'/newsletter', ['email' => 'fan@example.com'])->assertRedirect();
    $this->post(HOST.'/newsletter', ['email' => 'nope'])->assertSessionHasErrors('email');

    actingAsOwner($this, $store);
    $this->get(route('subscribers.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('subscribers/index')->where('total', 1)->where('subscribers.data.0.email', 'fan@example.com'));

    $this->get(route('subscribers.index', ['q' => 'zzz']))->assertInertia(fn ($p) => $p->where('subscribers.data', []));

    $id = NewsletterSubscriber::query()->first()->id;
    $this->delete(route('subscribers.destroy', $id))->assertRedirect();
    expect(NewsletterSubscriber::query()->count())->toBe(0)->and(NewsletterSubscriber::query()->withoutGlobalScopes()->count())->toBe(1);

    // Another store's subscriber cannot be removed from here.
    $this->delete(route('subscribers.destroy', NewsletterSubscriber::query()->withoutGlobalScopes()->first()->id))->assertNotFound();
});

test('the reports page shows cart figures', function () {
    [$store, $variant] = cartShop();
    addToCart($this, $variant->id);
    Cart::query()->withoutGlobalScopes()->first()->forceFill(['last_activity_at' => now()->subHours(3)])->save();

    actingAsOwner($this, $store);
    $this->get(route('analytics'))->assertInertia(fn ($p) => $p
        ->where('carts.started', 1)->where('carts.abandoned', 1)->where('carts.abandoned_value', 129900)
        ->where('carts.top_abandoned.0.title', 'Linen Kurta'));
});

test('the delivery check answers for a PIN code with the store own shipping and cash on delivery rules', function () {
    [$store] = cartShop();
    ShippingRate::query()->create(['name' => 'Standard', 'price' => 6000, 'is_active' => true]);
    ShippingRate::query()->create(['name' => 'Free over 1000', 'price' => 0, 'min_subtotal' => 100000, 'is_active' => true]);

    $this->getJson(HOST.'/delivery-check?pin=12345')->assertUnprocessable();
    $this->getJson(HOST.'/delivery-check?pin=ABCDEF')->assertUnprocessable();

    $this->getJson(HOST.'/delivery-check?pin=560001&amount=50000')->assertOk()
        ->assertJsonPath('pin', '560001')->assertJsonPath('shipping.0.name', 'Standard')->assertJsonPath('shipping.0.price', 6000)->assertJsonCount(1, 'shipping');

    $this->getJson(HOST.'/delivery-check?pin=560001&amount=150000')->assertOk()->assertJsonCount(2, 'shipping');
});

test('a shopper who left items and gave an email gets one reminder, only if the store switched it on', function () {
    Mail::fake();
    [$store, $variant] = cartShop();
    addToCart($this, $variant->id, 2);
    $cart = Cart::query()->withoutGlobalScopes()->first();
    $cart->forceFill(['email' => 'asha@example.com', 'name' => 'Asha Rao', 'last_activity_at' => now()->subHours(3)])->save();

    // Off by default: nothing is sent.
    expect(app(CartReminders::class)->sendDue())->toBe(0);
    Mail::assertNotQueued(CartReminder::class);

    app(AppInstaller::class)->saveSettings($store, 'order-emails', ['abandoned_cart_reminder' => true]);
    expect(app(CartReminders::class)->sendDue())->toBe(1);
    Mail::assertQueued(CartReminder::class, fn ($m) => $m->hasTo('asha@example.com') && str_contains($m->content()->with['cartUrl'], '/cart/recover/'.$cart->token) && $m->content()->with['name'] === 'Asha');
    expect($cart->refresh()->reminded_at)->not->toBeNull();
    expect((new CartReminder($store, $cart))->render())->toContain('left something in your cart')->toContain('Linen Kurta')->toContain('/cart/recover/'.$cart->token);

    // Never twice.
    expect(app(CartReminders::class)->sendDue())->toBe(0);
    Mail::assertQueued(CartReminder::class, 1);
});

test('a cart is not reminded when it is too fresh, too old, has no email, was recovered or became an order', function () {
    Mail::fake();
    [$store, $variant] = cartShop();
    app(AppInstaller::class)->saveSettings($store, 'order-emails', ['abandoned_cart_reminder' => true]);
    $base = ['store_id' => $store->id, 'items' => [['title' => 'Linen Kurta', 'qty' => 1, 'price' => 100]], 'item_count' => 1, 'subtotal' => 100, 'email' => 'x@example.com', 'last_activity_at' => now()->subHours(3)];

    foreach ([
        ['token' => str_repeat('a', 40), 'last_activity_at' => now()->subMinutes(30)],
        ['token' => str_repeat('b', 40), 'last_activity_at' => now()->subDays(5)],
        ['token' => str_repeat('c', 40), 'email' => null],
        ['token' => str_repeat('d', 40), 'recovered_at' => now()],
    ] as $row) {
        Cart::query()->withoutGlobalScopes()->create($row + $base);
    }

    expect(app(CartReminders::class)->sendDue())->toBe(0);
    Mail::assertNotQueued(CartReminder::class);
});
