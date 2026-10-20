<?php

use App\Models\Category;
use App\Models\StoreTheme;
use App\Storefront\StorefrontProvisioner;

function navStore($test): App\Models\Store
{
    $store = actingAsOwner($test);
    app(StorefrontProvisioner::class)->ensure($store);

    return $store;
}

test('the navigation page shows the menus, the store pages and what each item points to', function () {
    $store = navStore($this);
    $category = Category::create(['title' => 'Sarees', 'slug' => 'sarees', 'is_visible' => true]);
    $theme = StoreTheme::query()->firstOrFail();
    $regions = $theme->regions;
    $regions['header']['props']['links'] = [['label' => 'Women', 'link' => ['kind' => 'category', 'id' => $category->id]], ['label' => 'Cart', 'link' => ['kind' => 'route', 'value' => 'cart']]];
    $theme->update(['regions' => $regions]);

    $this->get('/online-store/navigation')->assertOk()->assertInertia(fn ($p) => $p
        ->component('online-store/navigation')->has('footer')
        ->where('header.0.target', 'Category: Sarees')->where('header.1.target', 'Store page: Cart')
        ->where('system', fn ($pages) => collect($pages)->pluck('key')->all() === ['cart', 'search', 'login', 'register', 'account', 'orders']));
});

test('store pages show only while they exist: no account pages without accounts, no app pages while the app is off', function () {
    $store = navStore($this);
    $keys = fn () => collect(App\Storefront\SystemPages::for($store->refresh()))->keys()->all();

    expect($keys())->not->toContain('wishlist')->not->toContain('rewards');

    app(App\Platform\Apps\AppInstaller::class)->enable($store, 'wishlist');
    app(App\Platform\Apps\AppInstaller::class)->enable($store, 'rewards');
    expect($keys())->toContain('wishlist')->toContain('rewards');

    $store->updateSettings(['customer_accounts' => 'off']);
    expect($keys())->toBe(['cart', 'search', 'wishlist']);
});

test('a menu can link to any store page, and only to real ones', function () {
    $store = navStore($this);
    app(App\Platform\Apps\AppInstaller::class)->enable($store, 'wishlist');
    $menu = fn (array $link) => ['header' => [['label' => 'Go', 'link' => $link]], 'footer' => []];

    foreach ([['kind' => 'route'], ['kind' => 'route', 'value' => 'admin'], ['kind' => 'route', 'value' => '/etc/passwd'], ['kind' => 'route', 'value' => 'https://evil.example']] as $bad) {
        $this->put('/online-store/navigation', $menu($bad))->assertSessionHasErrors();
    }

    $this->put('/online-store/navigation', $menu(['kind' => 'route', 'value' => 'wishlist']))->assertSessionHasNoErrors();
    $this->put('/online-store/navigation', ['header' => [['label' => 'Cart', 'link' => ['kind' => 'route', 'value' => 'cart']], ['label' => 'Wish', 'link' => ['kind' => 'route', 'value' => 'wishlist']]], 'footer' => []])->assertSessionHasNoErrors();

    // On the storefront each one becomes the store's own address; a page that stops existing becomes a dead link and is dropped.
    $this->get('http://'.$store->domain().'/')->assertInertia(fn ($p) => $p->where('regions.header.props.links', fn ($l) => collect($l)->pluck('link.href')->all() === ['/cart', '/wishlist']));
    app(App\Platform\Apps\AppInstaller::class)->disable($store, 'wishlist');
    $this->get('http://'.$store->domain().'/')->assertInertia(fn ($p) => $p->where('regions.header.props.links', fn ($l) => collect($l)->pluck('link.href')->all() === ['/cart']));
});

test('the link picker loads products, categories and pages on demand, with search and paging', function () {
    $store = navStore($this);
    foreach (range(1, 25) as $n) {
        makeProduct($store, ['title' => sprintf('Shirt %02d', $n), 'slug' => "shirt-$n"]);
    }
    makeProduct($store, ['title' => 'Hidden draft', 'slug' => 'draft', 'status' => 'draft']);
    Category::create(['title' => 'Sarees', 'slug' => 'sarees', 'is_visible' => true]);
    Category::create(['title' => 'Kurtas', 'slug' => 'kurtas', 'is_visible' => false]);

    $first = $this->getJson('/online-store/navigation/targets?type=products')->assertOk()->json();
    expect($first['items'])->toHaveCount(20)->and($first['more'])->toBeTrue()->and($first['items'][0])->toMatchArray(['kind' => 'product', 'title' => 'Shirt 01']);

    $second = $this->getJson('/online-store/navigation/targets?type=products&page=2')->assertOk()->json();
    expect($second['items'])->toHaveCount(5)->and($second['more'])->toBeFalse();

    expect($this->getJson('/online-store/navigation/targets?type=products&q=Shirt 2')->json('items'))->toHaveCount(6)
        ->and($this->getJson('/online-store/navigation/targets?type=products&q=Hidden')->json('items'))->toBe([])
        ->and(collect($this->getJson('/online-store/navigation/targets?type=categories')->json('items'))->pluck('title')->all())->toBe(['Kurtas', 'Sarees']);

    foreach (['?type=orders', '?type=products&page=0', '?type=products&page=abc', '?type=products&q='.str_repeat('a', 81), ''] as $bad) {
        $this->getJson('/online-store/navigation/targets'.$bad)->assertUnprocessable();
    }
});

test('saving menus updates the live header and footer, with dropdown links, and any open draft too', function () {
    navStore($this);
    $category = Category::create(['title' => 'Sarees', 'slug' => 'sarees', 'is_visible' => true]);
    $theme = StoreTheme::query()->firstOrFail();
    $theme->update(['draft_regions' => $theme->regions]);

    $this->put('/online-store/navigation', [
        'header' => [
            ['label' => 'Women', 'link' => ['kind' => 'category', 'id' => $category->id], 'children' => [
                ['label' => 'Silk', 'link' => ['kind' => 'url', 'value' => 'https://example.com/silk']],
            ]],
            ['label' => 'Home', 'link' => ['kind' => 'home']],
        ],
        'footer' => [['title' => 'Help', 'links' => [['label' => 'Home', 'link' => ['kind' => 'home']]]]],
    ])->assertSessionHasNoErrors();

    $theme->refresh();
    foreach (['regions', 'draft_regions'] as $column) {
        expect($theme->{$column}['header']['props']['links'][0])->toBe(['label' => 'Women', 'link' => ['kind' => 'category', 'id' => $category->id], 'children' => [['label' => 'Silk', 'link' => ['kind' => 'url', 'value' => 'https://example.com/silk']]]])
            ->and($theme->{$column}['footer']['props']['columns'][0]['title'])->toBe('Help');
    }

    // The storefront renders the dropdown with resolved addresses.
    $this->get('http://'.$theme->store->slug.'.'.config('storefolks.store_domain').'/')->assertOk();
});

test('menus are checked: names are required, link types are limited and sizes are capped', function () {
    navStore($this);

    $this->put('/online-store/navigation', ['header' => [['label' => '', 'link' => ['kind' => 'javascript']]], 'footer' => []])
        ->assertSessionHasErrors(['header.0.label', 'header.0.link.kind']);

    $this->put('/online-store/navigation', ['header' => array_fill(0, 9, ['label' => 'A', 'link' => ['kind' => 'home']]), 'footer' => []])
        ->assertSessionHasErrors('header');
});
