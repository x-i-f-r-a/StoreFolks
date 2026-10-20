<?php

use App\Models\Store;
use App\Storefront\Demo\DemoData;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeService;

test('the setup guide marks store creation as done and the rest as pending', function () {
    $store = Store::factory()->create();

    $this->actingAs($store->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('setupGuide.0.key', 'create_store')
            ->where('setupGuide.0.done', true)
            ->where('setupGuide.1.done', false)
            ->where('stats.orders', 0));
});

test('the business details step completes once phone, address and state are saved', function () {
    $store = Store::factory()->create([
        'phone' => '9876543210',
        'address_line' => '12 MG Road',
        'state' => 'Karnataka',
    ]);

    $this->actingAs($store->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('setupGuide', fn ($steps) => collect($steps)->firstWhere('key', 'business_details')['done'] === true));
});

test('sample products do not count as the first product, and the theme and domain steps link to their pages', function () {
    $store = Store::factory()->create(['slug' => 'acme']);
    $this->actingAs($store->owner);
    app(StorefrontProvisioner::class)->ensure($store);
    app(DemoData::class)->install($store, 'fashion');

    $step = fn ($page, string $key) => collect($page->toArray()['props']['setupGuide'])->firstWhere('key', $key);

    $this->get(route('dashboard'))->assertInertia(function ($page) use ($step) {
        expect($step($page, 'add_product')['done'])->toBeFalse()
            ->and($step($page, 'choose_template')['done'])->toBeFalse()
            ->and($step($page, 'choose_template')['href'])->toBe(route('online-store.index', absolute: false))
            ->and($step($page, 'connect_domain')['href'])->toBe(route('settings.domains.index', absolute: false));
    });

    app(ThemeService::class)->apply($store, 'bloom', live: true);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => expect($step($page, 'choose_template')['done'])->toBeTrue());
});

test('the dashboard compares this month with the one before and lists top products', function () {
    $store = Store::factory()->create();

    $this->actingAs($store->owner)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('previous', fn ($p) => $p->hasAll(['sales', 'orders', 'average_order_value', 'customers']))
        ->where('topProducts', []));
});

test('the dashboard lists what needs attention from real counts', function () {
    $store = Store::factory()->create(['slug' => 'acme']);
    $this->actingAs($store->owner);
    app(StorefrontProvisioner::class)->ensure($store);

    $out = makeProduct($store, ['title' => 'Gone'], ['price' => 10000, 'inventory_quantity' => 0]);
    makeProduct($store, ['title' => 'Plenty'], ['price' => 10000, 'inventory_quantity' => 50]);
    makeProduct($store, ['title' => 'Almost'], ['price' => 10000, 'inventory_quantity' => 2]);
    makeProduct($store, ['title' => 'Hidden', 'status' => 'draft'], ['price' => 10000, 'inventory_quantity' => 5]);

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('attention.outOfStock', 1)
        ->where('attention.lowStock', 1)
        ->where('attention.drafts', 1)
        ->where('attention.toShip', 0)
        ->where('attention.unpaid', 0));
});
