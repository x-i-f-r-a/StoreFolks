<?php

use App\Mail\Store\StoreMessage;
use App\Models\Customer;
use App\Platform\Apps\AppInstaller;
use App\Models\Store;
use Illuminate\Routing\Middleware\ThrottleRequests;

// accountShop(), ACCT come from CustomerAccountsTest.php; makeProduct(), actingAsOwner() from Pest.php (run these files together).

test('every page carries the headers that stop framing, type guessing and leaking addresses', function () {
    accountShop();

    foreach ([ACCT.'/', ACCT.'/cart', ACCT.'/robots.txt'] as $url) {
        $this->get($url)->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }
});

test('ids must be real record numbers, not zero, negative or absurd', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $store = accountShop();
    app(AppInstaller::class)->enable($store, 'wishlist');
    makeProduct($store);

    foreach ([0, -5, 'abc', 99999999999999] as $bad) {
        $this->post(ACCT.'/cart/add', ['variant_id' => $bad])->assertSessionHasErrors('variant_id');
        $this->post(ACCT.'/cart/update', ['variant_id' => $bad, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        $this->post(ACCT.'/cart/remove', ['variant_id' => $bad])->assertSessionHasErrors('variant_id');
        $this->post(ACCT.'/wishlist/toggle', ['product_id' => $bad])->assertSessionHasErrors('product_id');
        $this->getJson(ACCT.'/delivery-check?pin=560001&product='.$bad)->assertUnprocessable();
    }

    foreach ([0, 101, -1, 'x'] as $bad) {
        $this->post(ACCT.'/cart/add', ['variant_id' => 1, 'quantity' => $bad])->assertSessionHasErrors('quantity');
    }
});

test('login and password fields have a length ceiling, so a huge value is refused before it is hashed', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    accountShop();
    $long = str_repeat('a', 300);

    $this->post(ACCT.'/account/login', ['email' => $long.'@example.com', 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
    $this->post(ACCT.'/account/login', ['email' => 'a@example.com', 'password' => $long])->assertSessionHasErrors('password');
    $this->post(ACCT.'/account/register', ['name' => 'A B', 'email' => 'a@example.com', 'password' => $long, 'password_confirmation' => $long])->assertSessionHasErrors('password');
    $this->post(ACCT.'/newsletter', ['email' => $long.'@example.com'])->assertSessionHasErrors('email');
    $this->post(ACCT.'/account/forgot-password', ['email' => $long.'@example.com'])->assertSessionHasErrors('email');
});

test('checkout refuses missing, malformed and oversized details with a message for each', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $store = accountShop();
    $product = makeProduct($store, [], ['price' => 100000, 'inventory_quantity' => 5]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $product->variants->first()->id]);

    $good = ['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210', 'line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001', 'payment_method' => 'cod'];

    foreach ([
        'name' => ['', 'A', str_repeat('n', 101)],
        'email' => ['', 'not-an-email', str_repeat('e', 250).'@x.com'],
        'phone' => ['', '12345', '5876543210', '98765432101', 'abcdefghij'],
        'line1' => ['', str_repeat('l', 256)],
        'city' => ['', str_repeat('c', 101)],
        'state' => ['', 'Atlantis'],
        'pincode' => ['', '056001', '5600', 'abcdef'],
        'payment_method' => ['', 'bitcoin'],
        'notes' => [str_repeat('n', 501)],
        'shipping_rate_id' => [0, -1, 'x'],
    ] as $field => $values) {
        foreach ($values as $value) {
            $this->post(ACCT.'/checkout', [$field => $value] + $good)->assertSessionHasErrors($field);
        }
    }
});

test('the apps endpoints only accept the shape they expect', function () {
    $store = accountShop();
    actingAsOwner($this, $store);

    $this->post('/apps/wishlist/toggle', [])->assertSessionHasErrors('enabled');
    $this->post('/apps/wishlist/toggle', ['enabled' => 'maybe'])->assertSessionHasErrors('enabled');
    $this->post('/apps/wishlist/toggle', ['enabled' => true])->assertRedirect();

    $this->put('/apps/whatsapp/settings', ['settings' => 'not an array'])->assertSessionHasErrors('settings');
    $this->put('/apps/whatsapp/settings', [])->assertSessionHasErrors('settings');
    $this->put('/apps/whatsapp/settings', ['settings' => ['phone' => str_repeat('9', 501)]])->assertSessionHasErrors('settings.phone');
    $this->put('/apps/whatsapp/settings', ['settings' => ['phone' => ['nested' => 'array']]])->assertSessionHasErrors();

    $this->put('/apps/whatsapp/settings', ['settings' => ['phone' => '9876543210', 'not_declared' => 'x']])->assertRedirect();
    expect(app(AppInstaller::class)->setting($store, 'whatsapp', 'phone'))->toBe('9876543210')
        ->and(app(AppInstaller::class)->setting($store, 'whatsapp', 'not_declared'))->toBeNull();
});

test('menu links must go somewhere safe', function () {
    $store = accountShop();
    actingAsOwner($this, $store);
    $menu = fn (array $link) => ['header' => [['label' => 'Link', 'link' => $link]], 'footer' => []];

    foreach ([
        ['kind' => 'url', 'value' => 'javascript:alert(1)'],
        ['kind' => 'url', 'value' => 'data:text/html;base64,PHNjcmlwdD4='],
        ['kind' => 'url', 'value' => '//evil.example.com'],
        ['kind' => 'url', 'value' => 'ftp://example.com'],
        ['kind' => 'url'],
        ['kind' => 'category'],
        ['kind' => 'product', 'id' => 0],
        ['kind' => 'page'],
        ['kind' => 'unknown'],
    ] as $bad) {
        $this->put(route('online-store.navigation.update'), $menu($bad))->assertSessionHasErrors();
    }

    $this->put(route('online-store.navigation.update'), $menu(['kind' => 'url', 'value' => 'https://example.com/sale']))->assertSessionHasNoErrors();
});

test('shopper writes and account changes are rate limited', function () {
    accountShop();
    $routes = collect(app('router')->getRoutes()->getRoutes());

    foreach (['cart.remove', 'account.profile.update', 'account.addresses.store', 'account.addresses.update', 'account.addresses.destroy', 'wishlist.toggle', 'locale', 'newsletter', 'checkout.place', 'checkout.contact', 'account.login.attempt', 'questions.ask', 'rewards.redeem', 'credit.redeem', 'cart.add', 'cart.discount'] as $name) {
        $route = $routes->first(fn ($r) => $r->getName() === "storefront.$name" || $r->getName() === $name);

        expect($route)->not->toBeNull("$name is missing");
        expect(collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'throttle:')))->toBeTrue("$name has no rate limit");
    }
});

test('shopper text is shown as text, never as markup, in the store owner email and on the page data', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $store = accountShop();
    app(AppInstaller::class)->enable($store, 'product-qa');
    makeProduct($store, ['title' => 'Linen Shirt', 'slug' => 'linen-shirt']);

    $this->post(ACCT.'/products/linen-shirt/questions', ['name' => '<b>Ravi</b>', 'question' => '<script>alert(1)</script> does it shrink?'])->assertSessionHasNoErrors();
    $html = (new StoreMessage($store, 'Subject', 'Hi,', ['<script>alert(1)</script> asked'], 'Answer it', 'https://example.com/questions'))->render();

    expect($html)->not->toContain('<script>alert(1)</script>')->toContain('&lt;script&gt;');
});
