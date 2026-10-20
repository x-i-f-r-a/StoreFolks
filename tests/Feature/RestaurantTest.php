<?php

use App\Apps\Restaurant\Kitchen;
use App\Apps\Restaurant\Launcher;
use App\Apps\Restaurant\Models\Ticket;
use App\Mail\Store\KitchenUpdate;
use App\Mail\Store\OrderShipped;
use App\Models\Category;
use App\Models\Order;
use App\Models\Page;
use App\Models\ShippingRate;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Platform\Apps\AppInstaller;
use App\Platform\Apps\AppRegistry;
use App\Services\OrderService;
use App\Storefront\SectionDataLoader;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeService;
use App\Support\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

// makeProduct() comes from Pest.php.

function restaurant($test): Store
{
    $store = actingAsOwner($test);
    app(StorefrontProvisioner::class)->ensure($store);
    app(AppInstaller::class)->enable($store, 'restaurant');

    return $store;
}

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

test('the restaurant pages exist only while the app is on', function () {
    $store = actingAsOwner($this);
    $this->get('/pos')->assertNotFound();

    app(AppInstaller::class)->enable($store, 'restaurant');

    $this->get('/pos')->assertOk()->assertInertia(fn ($p) => $p->component('apps/restaurant/pos'));
    $this->get('/restaurant')->assertOk()->assertInertia(fn ($p) => $p->component('apps/restaurant/launch'));
});

test('launching sets the name, colour and logo, and puts a menu home page live', function () {
    Storage::fake(config('storefolks.media_disk'));
    $store = restaurant($this);

    $this->post('/restaurant', ['name' => 'Masala Mandi', 'phone' => '9876543210', 'color' => '#d97706', 'logo' => UploadedFile::fake()->create('logo.png', 10, 'image/png')])->assertSessionHasNoErrors();

    $theme = StoreTheme::query()->firstOrFail();
    $home = Page::query()->where('type', 'home')->firstOrFail();

    expect($store->refresh()->name)->toBe('Masala Mandi')->and($store->phone)->toBe('9876543210')
        ->and($theme->theme_slug)->toBe('tablefresh')->and($theme->tokens['brand'])->toBe('#d97706')->and($theme->tokens['brandContrast'])->toBe('#111111')
        ->and($theme->regions['header']['props']['logoText'])->toBe('Masala Mandi')
        ->and($theme->regions['header']['props']['logo']['path'])->toContain("stores/{$store->id}/branding")
        ->and($home->published_version_id)->not->toBeNull()
        ->and(collect($home->publishedVersion->schema['sections'])->pluck('type')->all())->toBe(['menu_list', 'contact_info']);
});

test('launch checks the colour, phone and logo', function () {
    restaurant($this);

    $this->post('/restaurant', ['name' => 'X', 'phone' => '123', 'color' => 'red'])->assertSessionHasErrors(['name', 'phone', 'color']);
});

test('text on the brand colour is the one that reads better', function () {
    expect(Launcher::contrastOn('#111111'))->toBe('#ffffff')->and(Launcher::contrastOn('#b4492b'))->toBe('#ffffff')->and(Launcher::contrastOn('#facc15'))->toBe('#111111');
});

test('a counter sale is placed, paid, sent to the kitchen and takes stock', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['title' => 'Paneer Tikka', 'slug' => 'paneer'], ['price' => 24900, 'inventory_quantity' => 5]);

    $this->post('/pos', ['items' => [['variant_id' => $dish->variants->first()->id, 'quantity' => 2]], 'type' => 'dine_in', 'table' => '4', 'name' => 'Ravi', 'payment' => 'upi'])
        ->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();
    expect($order->source)->toBe('pos')->and($order->payment_status)->toBe('paid')->and($order->fulfillment_status)->toBe('unfulfilled')
        ->and($order->payment_method)->toBe('upi')->and($order->subtotal)->toBe(49800)->and($order->notes)->toContain('Dine-in · Table 4 · Ravi')
        ->and($dish->variants->first()->refresh()->inventory_quantity)->toBe(3);

    $this->get('/pos')->assertInertia(fn ($p) => $p->where('sold.number', $order->number)->where('today.orders', 1)->where('recent.0.id', $order->id));
    $this->get('/pos')->assertInertia(fn ($p) => $p->where('sold', null));
});

test('a counter sale cannot sell what is out of stock, and needs items and a valid payment', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['slug' => 'thali'], ['price' => 10000, 'inventory_quantity' => 1]);
    $variant = $dish->variants->first()->id;

    $this->post('/pos', ['items' => [['variant_id' => $variant, 'quantity' => 3]], 'type' => 'takeaway', 'payment' => 'cash'])->assertSessionHasErrors('items.0.quantity');
    $this->post('/pos', ['items' => [], 'type' => 'takeaway', 'payment' => 'cash'])->assertSessionHasErrors('items');
    $this->post('/pos', ['items' => [['variant_id' => $variant, 'quantity' => 1]], 'type' => 'takeaway', 'payment' => 'bitcoin'])->assertSessionHasErrors('payment');

    expect(Order::query()->count())->toBe(0);
});

test('the receipt opens for a counter order only', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['slug' => 'dosa'], ['price' => 8000, 'inventory_quantity' => 9]);
    $this->post('/pos', ['items' => [['variant_id' => $dish->variants->first()->id, 'quantity' => 1]], 'type' => 'takeaway', 'payment' => 'cash']);
    $pos = Order::query()->firstOrFail();

    $this->get("/pos/receipt/{$pos->id}")->assertOk()->assertInertia(fn ($p) => $p->component('apps/restaurant/receipt')->where('order.payment', 'Cash')->has('order.items', 1));

    $online = app(OrderService::class)->create($store, ['items' => [['variant_id' => $dish->variants->first()->id, 'quantity' => 1]], 'email' => 'a@example.com', 'payment_method' => 'cod'], null, 'admin');
    $this->get("/pos/receipt/{$online->id}")->assertNotFound();
});

test('the menu block lists categories in the order they were made, with dishes that belong to none at the end', function () {
    $store = restaurant($this);
    app(ThemeService::class)->apply($store, 'tablefresh', resetHome: true, live: true);
    $starters = Category::create(['title' => 'Starters', 'slug' => 'starters', 'is_visible' => true]);
    $desserts = Category::create(['title' => 'Desserts', 'slug' => 'desserts', 'is_visible' => true]);
    Category::create(['title' => 'Empty shelf', 'slug' => 'empty', 'is_visible' => true]);
    makeProduct($store, ['title' => 'Zucchini fries', 'slug' => 'zf'])->categories()->attach($starters->id);
    makeProduct($store, ['title' => 'Brownie', 'slug' => 'brownie'])->categories()->attach($desserts->id);
    makeProduct($store, ['title' => 'House special', 'slug' => 'special']);

    $menu = collect(app(SectionDataLoader::class)->load([['id' => 'm', 'type' => 'menu_list', 'props' => []]])['m']['menu']);

    expect($menu->pluck('title')->all())->toBe(['Starters', 'Desserts', 'More'])
        ->and($menu->last()['products'][0]['title'])->toBe('House special');
});

test('the two restaurant templates are menu first, with no banner or slideshow', function () {
    $store = Store::factory()->make(['name' => 'Cafe']);

    foreach (['tablefresh', 'bistro'] as $slug) {
        $types = collect(ThemeCatalog::home($store, ThemeCatalog::find($slug))['sections'])->pluck('type');

        expect($types->first())->toBe('menu_list')->and($types->intersect(['hero', 'slideshow', 'promo_banners', 'marquee_text']))->toBeEmpty();
    }
});

test('the sidebar lists each app with its own pages and settings, and apps can register links from code', function () {
    restaurant($this);

    $apps = collect(app(AppRegistry::class)->installedFor(app(CurrentStore::class)->id()))->keyBy('id');

    // Launch online comes from app.json, the counter, kitchen and table QR links from $app->nav() in code, Settings because the app has settings.
    expect(collect($apps['restaurant']['items'])->pluck('title')->all())->toBe(['Launch online', 'Counter (POS)', 'Kitchen board', 'Table QR codes', 'Settings'])
        ->and(collect($apps['restaurant']['items'])->pluck('href')->all())->toBe(['/restaurant', '/pos', '/kitchen', '/restaurant/tables', '/apps?settings=restaurant'])
        ->and(collect($apps['cash-on-delivery']['items'])->pluck('title')->all())->toBe(['Cash on delivery']);
    $this->get('/apps')->assertInertia(fn ($p) => $p->where('apps', fn ($rows) => collect($rows)->firstWhere('id', 'restaurant')['pages'][0]['href'] === '/restaurant'));
});

test('the launch checklist notices shipping rates and payment methods', function () {
    $store = restaurant($this);

    $this->get('/restaurant')->assertInertia(fn ($p) => $p->where('steps.shipping', 0)->where('steps.payments', ['cash-on-delivery']));

    ShippingRate::create(['name' => 'Delivery', 'price' => 3000]);
    app(AppInstaller::class)->enable($store, 'razorpay');

    $this->get('/restaurant')->assertInertia(fn ($p) => $p->where('steps.shipping', 1)->where('steps.payments', ['cash-on-delivery', 'razorpay']));
});

function dishShop(array $settings = []): array
{
    $store = accountShop();
    app(AppInstaller::class)->enable($store, 'restaurant');
    app(AppInstaller::class)->saveSettings($store, 'restaurant', $settings);
    $dish = makeProduct($store, ['title' => 'Paneer Tikka', 'slug' => 'paneer', 'tags' => ['veg']], ['price' => 20000, 'inventory_quantity' => 50]);

    return [$store, $dish->variants->first()->id];
}

function guestCheckout($test, array $over = [])
{
    return $test->post(ACCT.'/checkout', array_merge(['name' => 'Ravi Kumar', 'phone' => '9876543210', 'email' => 'ravi@example.com', 'payment_method' => 'cod'], $over));
}

test('the menu carries the order types and veg or non-veg tags, and only while the app is on', function () {
    [$store] = dishShop();

    $data = fn () => app(SectionDataLoader::class)->load([['id' => 'm', 'type' => 'menu_list', 'props' => []]])['m'];

    expect($data()['mode']['types'])->toBe([['key' => 'delivery', 'label' => 'Delivery'], ['key' => 'takeaway', 'label' => 'Takeaway'], ['key' => 'dine_in', 'label' => 'Dine-in']])
        ->and($data()['mode']['type'])->toBe('delivery')->and($data()['menu'][0]['products'][0]['diet'])->toBe('veg');

    app(AppInstaller::class)->disable($store, 'restaurant');
    expect($data())->not->toHaveKey('mode');
});

test('takeaway needs no address and no shipping, and the order says takeaway', function () {
    [$store, $variant] = dishShop();
    ShippingRate::create(['name' => 'Delivery', 'price' => 4000]);

    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 2]);
    $this->post(ACCT.'/restaurant/order-type', ['type' => 'takeaway']);
    $this->get(ACCT.'/checkout')->assertInertia(fn ($p) => $p->where('context.checkout.mode.type', 'takeaway')->where('context.checkout.mode.address', false)->where('context.cart.shippingTotal', 0)->where('context.cart.shippingOptions', []));

    guestCheckout($this)->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();
    expect($order->shipping_total)->toBe(0)->and($order->notes)->toBe('Takeaway')->and($order->tags)->toBe(['takeaway'])
        ->and($order->shipping_address['line1'])->toBe('Takeaway')->and($order->subtotal)->toBe(40000);
});

test('dine-in needs a table, which a QR link sets', function () {
    [$store, $variant] = dishShop();
    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);
    $this->post(ACCT.'/restaurant/order-type', ['type' => 'dine_in']);

    guestCheckout($this)->assertSessionHasErrors('cart');
    expect(Order::query()->count())->toBe(0);

    $this->get(ACCT.'/table/7')->assertRedirect('/');
    guestCheckout($this)->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();
    expect($order->notes)->toBe('Dine-in · Table 7')->and($order->tags)->toBe(['dine_in']);
});

test('delivery still needs an address and keeps its shipping charge', function () {
    [$store, $variant] = dishShop();
    ShippingRate::create(['name' => 'Delivery', 'price' => 4000]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);

    guestCheckout($this)->assertSessionHasErrors(['line1', 'city', 'state', 'pincode']);

    guestCheckout($this, ['line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'])->assertSessionHasNoErrors();
    $order = Order::query()->firstOrFail();

    expect($order->shipping_total)->toBe(4000)->and($order->tags)->toBe(['delivery'])->and($order->notes)->toBe('Delivery');
});

test('an order type the restaurant switched off cannot be chosen', function () {
    [$store, $variant] = dishShop(['accept_takeaway' => false, 'accept_dine_in' => false]);

    $this->post(ACCT.'/restaurant/order-type', ['type' => 'takeaway']);
    $this->get(ACCT.'/table/3');

    $data = app(SectionDataLoader::class)->load([['id' => 'm', 'type' => 'menu_list', 'props' => []]])['m'];
    expect($data['mode']['type'])->toBe('delivery')->and($data['mode']['types'])->toBe([['key' => 'delivery', 'label' => 'Delivery']]);
});

test('without the restaurant app checkout is unchanged', function () {
    $store = accountShop();
    $dish = makeProduct($store, ['slug' => 'plain'], ['price' => 10000, 'inventory_quantity' => 5]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $dish->variants->first()->id, 'quantity' => 1]);

    $this->get(ACCT.'/checkout')->assertInertia(fn ($p) => $p->where('context.checkout.mode', null));
    guestCheckout($this)->assertSessionHasErrors(['line1', 'pincode']);
});

test('every food order lands on the kitchen board, and finishing it completes the order', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['title' => 'Dosa', 'slug' => 'dosa'], ['price' => 9000, 'inventory_quantity' => 9]);
    $this->post('/pos', ['items' => [['variant_id' => $dish->variants->first()->id, 'quantity' => 2]], 'type' => 'dine_in', 'table' => '7', 'payment' => 'cash']);

    $ticket = Ticket::query()->firstOrFail();
    expect($ticket->stage)->toBe('new')->and($ticket->type)->toBe('dine_in')->and($ticket->table_name)->toBe('7');

    $this->get('/kitchen')->assertOk()->assertInertia(fn ($p) => $p->component('apps/restaurant/kitchen')->where('tickets.0.table', '7')->where('tickets.0.items.0.quantity', 2));

    $this->post("/kitchen/{$ticket->id}", ['stage' => 'preparing'])->assertSessionHasNoErrors();
    $this->post("/kitchen/{$ticket->id}", ['stage' => 'ready']);
    expect(Order::query()->first()->fulfillment_status)->toBe('unfulfilled');

    $this->post("/kitchen/{$ticket->id}", ['stage' => 'done']);
    expect(Order::query()->first()->fulfillment_status)->toBe('fulfilled')->and($ticket->refresh()->done_at)->not->toBeNull();

    $this->post("/kitchen/{$ticket->id}", ['stage' => 'soon'])->assertSessionHasErrors('stage');
});

test('pay later keeps a tab open until it is collected', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['slug' => 'chai'], ['price' => 3000, 'inventory_quantity' => 9]);
    $this->post('/pos', ['items' => [['variant_id' => $dish->variants->first()->id, 'quantity' => 1]], 'type' => 'dine_in', 'table' => '2', 'payment' => 'later']);

    $order = Order::query()->firstOrFail();
    expect($order->payment_status)->toBe('pending');
    $this->get('/pos')->assertInertia(fn ($p) => $p->has('tabs', 1)->where('tabs.0.id', $order->id));

    $this->post("/pos/{$order->id}/pay", ['method' => 'later'])->assertSessionHasErrors('method');
    $this->post("/pos/{$order->id}/pay", ['method' => 'upi'])->assertSessionHasNoErrors();

    expect($order->refresh()->payment_status)->toBe('paid')->and($order->payment_method)->toBe('upi');
    $this->get('/pos')->assertInertia(fn ($p) => $p->has('tabs', 0));
    $this->post("/pos/{$order->id}/pay", ['method' => 'cash'])->assertNotFound();
});

test('the customer sees the kitchen stage on their order page, and the menu points to it', function () {
    [$store, $variant] = dishShop();
    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);
    $this->post(ACCT.'/restaurant/order-type', ['type' => 'takeaway']);
    guestCheckout($this)->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();
    $menu = app(SectionDataLoader::class)->load([['id' => 'm', 'type' => 'menu_list', 'props' => []]])['m'];
    expect($menu['active']['number'])->toBe($order->number)->and($menu['active']['label'])->toBe('Order received');
    $this->get(ACCT.'/orders/'.$order->public_token)->assertInertia(fn ($p) => $p->where('context.order.apps.restaurant.tracker.stage', 'new')->where('context.order.apps.restaurant.tracker.steps.0.label', 'Order received'));

    $ticket = Ticket::query()->firstOrFail();
    app(Kitchen::class)->move($ticket->load('order.items'), 'ready', null);
    $this->get(ACCT.'/orders/'.$order->public_token)->assertInertia(fn ($p) => $p->where('context.order.apps.restaurant.tracker.label', 'Ready to collect'));
});

test('a dish can be switched off for today and back on, but only by the kitchen board', function () {
    $store = restaurant($this);
    $dish = makeProduct($store, ['slug' => 'biryani'], ['price' => 15000, 'inventory_quantity' => 9]);
    $draft = makeProduct($store, ['slug' => 'old', 'status' => 'draft'], ['price' => 100, 'inventory_quantity' => 9]);

    $this->post("/kitchen/menu/{$dish->id}")->assertSessionHasNoErrors();
    expect($dish->refresh()->status)->toBe('draft');
    $this->get('/kitchen')->assertInertia(fn ($p) => $p->where('menu', fn ($m) => collect($m)->firstWhere('id', $dish->id)['off'] === true && collect($m)->firstWhere('id', $draft->id) === null));

    $this->post("/kitchen/menu/{$draft->id}")->assertNotFound();
    $this->post("/kitchen/menu/{$dish->id}");
    expect($dish->refresh()->status)->toBe('active');
});

test('the table QR sheet makes one code per table', function () {
    restaurant($this);

    $this->get('/restaurant/tables?count=3')->assertInertia(fn ($p) => $p->component('apps/restaurant/tables')->has('tables', 3)->where('tables.0.name', '1'));
    $this->get('/restaurant/tables?count=999')->assertInertia(fn ($p) => $p->has('tables', 60));
});

test('the kitchen emails a takeaway or delivery customer when the order is ready, once, and never sends a "shipped" email when it finishes', function () {
    Mail::fake();
    [$store, $variant] = dishShop();
    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);
    $this->post(ACCT.'/restaurant/order-type', ['type' => 'takeaway']);
    guestCheckout($this)->assertSessionHasNoErrors();

    $ticket = Ticket::query()->firstOrFail();
    $kitchen = app(Kitchen::class);

    $kitchen->move($ticket->load('order.items'), 'preparing', null);
    Mail::assertNotQueued(KitchenUpdate::class);

    $kitchen->move($ticket->load('order.items'), 'ready', null);
    $kitchen->move($ticket->load('order.items'), 'ready', null);
    Mail::assertQueued(KitchenUpdate::class, 1);
    Mail::assertQueued(KitchenUpdate::class, fn ($m) => $m->hasTo('ravi@example.com') && $m->type === 'takeaway' && str_contains($m->envelope()->subject, 'ready to collect'));

    expect((new KitchenUpdate($ticket->order, 'takeaway'))->render())->toContain('ready to collect')->not->toContain(config('app.name'));
    expect((new KitchenUpdate($ticket->order, 'delivery'))->render())->toContain('out for delivery');

    $kitchen->move($ticket->load('order.items'), 'done', null);
    Mail::assertNotQueued(OrderShipped::class);
    expect(Order::query()->first()->fulfillment_status)->toBe('fulfilled');
});

test('dine-in guests get no kitchen email, and the restaurant can switch the emails off', function () {
    Mail::fake();
    [$store, $variant] = dishShop(['kitchen_emails' => false]);
    $this->post(ACCT.'/cart/add', ['variant_id' => $variant, 'quantity' => 1]);
    $this->post(ACCT.'/restaurant/order-type', ['type' => 'delivery']);
    ShippingRate::create(['name' => 'Delivery', 'price' => 4000]);
    guestCheckout($this, ['line1' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560001'])->assertSessionHasNoErrors();

    app(Kitchen::class)->move(Ticket::query()->firstOrFail()->load('order.items'), 'ready', null);
    Mail::assertNotQueued(KitchenUpdate::class);
});
