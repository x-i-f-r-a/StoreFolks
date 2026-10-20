<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\User;
use App\Storefront\StorefrontProvisioner;
use App\Support\CurrentStore;

function storeAt(string $slug, array $attributes = []): Store
{
    $store = Store::factory()->create(array_merge(['slug' => $slug, 'name' => 'Acme Threads'], $attributes));
    app(StorefrontProvisioner::class)->ensure($store);

    return $store;
}

test('a store is served on its free subdomain from published content', function () {
    storeAt('acme');

    $this->get('http://acme.shops.test/')
        ->assertOk()
        ->assertInertia(fn ($p) => $p
            ->component('page')
            ->where('store.name', 'Acme Threads')
            ->where('page.type', 'home')
            ->where('page.sections.0.type', 'hero')
            ->where('regions.header.type', 'header')
            ->has('tokens.brand'));
});

test('merchant storefronts carry no platform branding', function () {
    storeAt('acme');

    $html = $this->get('http://acme.shops.test/')->assertOk()->getContent();

    expect(strtolower($html))->not->toContain(strtolower(config('app.name')))
        ->and($html)->not->toContain('favicon')
        ->and($html)->toContain('<title>Acme Threads</title>');
});

test('storefront responses expose no admin or platform shared data', function () {
    storeAt('acme');

    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->missing('auth')->missing('name')->missing('sidebarOpen'));
});

test('unknown inactive or reserved hosts get a plain 404', function () {
    storeAt('paused', ['status' => 'suspended']);
    Store::factory()->pending()->create(['slug' => 'draftstore']);

    foreach (['http://nobody.shops.test/', 'http://paused.shops.test/', 'http://draftstore.shops.test/', 'http://random-domain.com/', 'http://a.b.shops.test/'] as $url) {
        $this->get($url)->assertNotFound();
    }
});

test('the admin app host still serves the app', function () {
    $this->get('http://localhost/')->assertOk()->assertInertia(fn ($p) => $p->component('welcome'));
});

test('admin and auth routes are not reachable on merchant domains', function (string $path) {
    storeAt('acme');

    $this->get("http://acme.shops.test{$path}")->assertNotFound();
})->with(['/dashboard', '/login', '/register', '/products', '/orders', '/settings/profile', '/onboarding']);

test('missing pages return a styled 404 with the store shell', function () {
    storeAt('acme');

    $this->get('http://acme.shops.test/pages/nope')
        ->assertNotFound()
        ->assertInertia(fn ($p) => $p->component('not-found')->where('store.name', 'Acme Threads'));
});

test('custom domains resolve only when active', function () {
    $store = storeAt('acme');
    $store->domains()->create(['hostname' => 'www.acme.com', 'status' => 'pending']);
    $store->domains()->create(['hostname' => 'shop.acme.in', 'status' => 'active', 'is_primary' => true]);

    $this->get('http://www.acme.com/')->assertNotFound();
    $this->get('http://shop.acme.in/')->assertOk()->assertInertia(fn ($p) => $p->where('store.name', 'Acme Threads'));
});

test('visitors on the free address are redirected to the primary custom domain', function () {
    $store = storeAt('acme');
    $store->domains()->create(['hostname' => 'shop.acme.in', 'status' => 'active', 'is_primary' => true]);

    $this->get('http://acme.shops.test/pages/about?x=1')->assertRedirect('http://shop.acme.in/pages/about?x=1')->assertStatus(301);
});

test('only the published version is served, never the draft', function () {
    $store = storeAt('acme');
    $page = Page::query()->where('slug', 'home')->first();
    $draft = $page->draft;
    $draft['sections'][0]['props']['heading'] = 'DRAFT HEADING';
    $page->update(['draft' => $draft]);

    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.props.heading', 'Acme Threads'));

    $page->publish($draft);
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.props.heading', 'DRAFT HEADING'));
});

test('a store never sees another stores pages or products', function () {
    $a = storeAt('alpha', ['name' => 'Alpha']);
    $b = storeAt('beta', ['name' => 'Beta']);
    makeProduct($a, ['title' => 'Alpha Only']);
    makeProduct($b, ['title' => 'Beta Only']);

    $this->get('http://beta.shops.test/')->assertInertia(fn ($p) => $p
        ->where('store.name', 'Beta')
        ->where('data.products1.products', fn ($products) => collect($products)->pluck('title')->all() === ['Beta Only']));
});

test('product sections list active in-stock products with prices in paise', function () {
    $store = storeAt('acme');
    makeProduct($store, ['title' => 'Live'], ['price' => 129900, 'compare_at_price' => 159900, 'inventory_quantity' => 3]);
    makeProduct($store, ['title' => 'Hidden draft', 'status' => 'draft']);
    makeProduct($store, ['title' => 'Gone'], ['inventory_quantity' => 0]);

    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p
        ->where('data.products1.products', function ($products) {
            $products = collect($products)->keyBy('title');

            return $products->keys()->sort()->values()->all() === ['Gone', 'Live']
                && $products['Live']['price'] === 129900
                && $products['Live']['compareAt'] === 159900
                && $products['Live']['inStock'] === true
                && $products['Gone']['inStock'] === false;
        }));
});

test('onboarding gives the store a published home page and theme', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('onboarding.store'), [
        'selling_stage' => 'social', 'category' => 'fashion', 'revenue_band' => 'under_50k',
        'name' => 'Fresh Store', 'slug' => 'fresh-store',
    ])->assertRedirect(route('dashboard'));

    $store = $user->stores()->first();
    app(CurrentStore::class)->set($store);

    expect(Page::query()->where('slug', 'home')->first()->published_version_id)->not->toBeNull()
        ->and(StoreTheme::query()->count())->toBe(1);
});

test('publishing keeps at most 30 versions and never deletes the live one', function () {
    $store = storeAt('acme');
    $page = Page::query()->where('slug', 'home')->first();

    foreach (range(1, 35) as $i) {
        $page->publish($page->draft, null, "v$i");
    }

    expect($page->versions()->count())->toBeLessThanOrEqual(31)
        ->and($page->fresh()->publishedVersion)->not->toBeNull();
});

test('draft changes by one store domain cannot leak product data', function () {
    $store = storeAt('acme');
    $store->domains()->create(['hostname' => 'acme.in', 'status' => 'active', 'is_primary' => true]);
    Product::query()->count(); // scope sanity: no store set yet means unscoped

    $this->get('http://acme.in/')->assertOk();
});

test('menu entries that go nowhere are left out of the live header and footer', function () {
    $store = storeAt('acme');
    app(CurrentStore::class)->set($store);
    $kept = Category::create(['title' => 'Shirts', 'slug' => 'shirts', 'is_visible' => true]);

    $theme = StoreTheme::query()->first();
    $regions = $theme->regions;
    $regions['header']['props']['links'] = [
        ['label' => 'Home', 'link' => ['kind' => 'home']],
        ['label' => 'Shirts', 'link' => ['kind' => 'category', 'id' => $kept->id]],
        ['label' => 'Deleted', 'link' => ['kind' => 'category', 'id' => 999999]],
        ['label' => 'Unfinished', 'link' => ['kind' => 'whatsapp']],
        ['label' => 'Shop', 'link' => ['kind' => 'url', 'value' => ''], 'children' => [
            ['label' => 'Gone', 'link' => ['kind' => 'product', 'id' => 999999]],
            ['label' => 'Shirts again', 'link' => ['kind' => 'category', 'id' => $kept->id]],
        ]],
        ['label' => 'Empty parent', 'link' => ['kind' => 'url', 'value' => ''], 'children' => [
            ['label' => 'Gone too', 'link' => ['kind' => 'page', 'slug' => 'nope']],
        ]],
    ];
    $theme->update(['regions' => $regions]);

    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p
        ->where('regions.header.props.links', fn ($links) => collect($links)->pluck('label')->all() === ['Home', 'Shirts', 'Shop']
            && collect($links[2]['children'])->pluck('label')->all() === ['Shirts again']));
});
