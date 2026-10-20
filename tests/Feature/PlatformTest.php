<?php

use App\Models\Page;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\User;
use App\Storefront\StorefrontProvisioner;

function platformTeam(): User
{
    config(['storefolks.admin_emails' => ['team@example.test']]);

    return User::factory()->create(['email' => 'team@example.test', 'name' => 'Team Lead']);
}

test('the control room is for the platform team only', function () {
    $team = platformTeam();
    $merchant = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $merchant->id]);

    $urls = [route('platform.index'), route('platform.index', ['tab' => 'stores'])];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect();
    }

    foreach ($urls as $url) {
        $this->actingAs($merchant)->get($url)->assertNotFound();
    }

    foreach ($urls as $url) {
        $this->actingAs($team)->get($url)->assertOk();
    }

    $this->actingAs($merchant)->patch(route('platform.stores.status', $store), ['status' => 'suspended'])->assertNotFound();
    expect($store->refresh()->status)->toBe('active');
});

test('the overview counts accounts, stores and what is waiting', function () {
    $team = platformTeam();
    $owner = User::factory()->create(['name' => 'Asha Rao']);
    Store::factory()->create(['owner_id' => $owner->id, 'name' => 'Asha Threads']);
    Store::factory()->create(['owner_id' => User::factory(), 'onboarded_at' => null]);
    Store::factory()->create(['owner_id' => User::factory(), 'status' => 'suspended']);
    Publisher::query()->create(['slug' => 'newdev', 'name' => 'New Dev', 'status' => 'pending']);

    $this->actingAs($team)->get(route('platform.index'))->assertInertia(fn ($p) => $p
        ->component('platform/index')->where('tab', 'overview')
        ->where('stats.accounts', 4)->where('stats.stores', 2)->where('stats.activeStores', 1)->where('stats.inSetup', 1)->where('stats.developersWaiting', 1)
        ->has('recent'));
});

test('merchants can be searched and show their stores', function () {
    $team = platformTeam();
    $asha = User::factory()->create(['name' => 'Asha Rao', 'email' => 'asha@example.com']);
    Store::factory()->create(['owner_id' => $asha->id, 'name' => 'Asha Threads']);
    User::factory()->create(['name' => 'No Store Person']);

    $this->actingAs($team)->get(route('platform.index', ['tab' => 'merchants']))->assertInertia(fn ($p) => $p->where('tab', 'merchants')->has('merchants.data', 3));

    $this->actingAs($team)->get(route('platform.index', ['tab' => 'merchants', 'q' => 'asha']))->assertInertia(fn ($p) => $p
        ->has('merchants.data', 1)->where('merchants.data.0.stores.0.name', 'Asha Threads'));

    $this->actingAs($team)->get(route('platform.index', ['tab' => 'merchants', 'q' => 'No Store']))->assertInertia(fn ($p) => $p->where('merchants.data.0.stores', []));
});

test('stores can be filtered by whether they are live, offline or still being set up', function () {
    $team = platformTeam();
    Store::factory()->create(['name' => 'Live One']);
    Store::factory()->create(['name' => 'Off One', 'status' => 'suspended']);
    Store::factory()->create(['name' => 'Setup One', 'onboarded_at' => null]);

    $names = fn (string $status) => collect($this->actingAs($team)->get(route('platform.index', ['tab' => 'stores', 'status' => $status]))->viewData('page')['props']['stores']['data'])->pluck('name')->all();

    expect($names('active'))->toBe(['Live One'])->and($names('suspended'))->toBe(['Off One'])->and($names('setup'))->toBe(['Setup One']);
});

test('taking a store offline hides its storefront without deleting anything, and it can come back', function () {
    $team = platformTeam();
    $store = Store::factory()->create(['slug' => 'acme', 'name' => 'Acme Threads']);
    app(StorefrontProvisioner::class)->ensure($store);

    $this->get('http://acme.shops.test/')->assertOk();

    $this->actingAs($team)->patch(route('platform.stores.status', $store), ['status' => 'suspended'])->assertSessionHasNoErrors();
    expect($store->refresh()->status)->toBe('suspended');
    $this->get('http://acme.shops.test/')->assertNotFound();
    expect(Page::query()->withoutGlobalScopes()->where('store_id', $store->id)->exists())->toBeTrue();

    $this->actingAs($team)->patch(route('platform.stores.status', $store), ['status' => 'active']);
    $this->get('http://acme.shops.test/')->assertOk();

    $this->actingAs($team)->patch(route('platform.stores.status', $store), ['status' => 'deleted'])->assertSessionHasErrors('status');
});

test('only platform admins see the control room in the menu', function () {
    $team = platformTeam();
    $merchant = User::factory()->create();
    Store::factory()->create(['owner_id' => $merchant->id]);

    $this->actingAs($team)->get(route('developers.index'))->assertInertia(fn ($p) => $p->where('isPlatformAdmin', true));
    $this->actingAs($merchant)->get(route('developers.index'))->assertInertia(fn ($p) => $p->where('isPlatformAdmin', false));
});

test('demo stores are kept apart from merchants in every part of the control room', function () {
    $team = platformTeam();
    $merchant = User::factory()->create(['name' => 'Real Merchant']);
    Store::factory()->create(['owner_id' => $merchant->id, 'name' => 'Real Shop', 'slug' => 'real-shop']);
    $demoOwner = User::factory()->create(['name' => 'StoreFolks Demos', 'email' => 'demo@shops.test']);
    $demo = Store::factory()->create(['owner_id' => $demoOwner->id, 'name' => 'Aurora', 'slug' => 'demo-aurora', 'settings' => ['demo_store' => true]]);
    Store::factory()->create(['owner_id' => $demoOwner->id, 'name' => 'Bloom', 'slug' => 'demo-bloom', 'settings' => ['demo_store' => true]]);
    DB::table('orders')->insert(['store_id' => $demo->id, 'number' => 1, 'status' => 'open', 'total' => 100, 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($team);
    $stores = fn ($tab) => collect($this->get(route('platform.index', ['tab' => $tab]))->assertOk()->viewData('page')['props'][$tab === 'demos' ? 'demos' : $tab]);

    // The counts are merchants only; the demo stores have their own number.
    $this->get(route('platform.index'))->assertInertia(fn ($p) => $p
        ->where('stats.demoStores', 2)->where('stats.stores', 1)->where('stats.activeStores', 1)->where('stats.orders', 0)
        ->where('stats.accounts', 2) // the team account and the real merchant, not the demo owner
        ->where('recent', fn ($r) => collect($r)->pluck('name')->doesntContain('StoreFolks Demos')));

    $this->get(route('platform.index', ['tab' => 'stores']))->assertInertia(fn ($p) => $p
        ->where('stores.data', fn ($rows) => collect($rows)->pluck('slug')->all() === ['real-shop']));
    $this->get(route('platform.index', ['tab' => 'merchants']))->assertInertia(fn ($p) => $p
        ->where('merchants.data', fn ($rows) => collect($rows)->pluck('name')->doesntContain('StoreFolks Demos') && collect($rows)->pluck('name')->contains('Real Merchant')));

    $this->get(route('platform.index', ['tab' => 'demos']))->assertInertia(fn ($p) => $p
        ->where('demos', fn ($rows) => collect($rows)->pluck('name')->all() === ['Aurora', 'Bloom'])->where('demos.0.domain', 'demo-aurora.shops.test'));

    // Searching the stores tab never turns up a demo store either.
    $this->get(route('platform.index', ['tab' => 'stores', 'q' => 'aurora']))->assertInertia(fn ($p) => $p->where('stores.data', []));
});

test('the platform team can turn a merchant off and on: signed out, blocked, stores offline, then restored', function () {
    $team = platformTeam();
    $merchant = User::factory()->create(['name' => 'Asha', 'email' => 'asha@example.test']);
    $live = Store::factory()->create(['owner_id' => $merchant->id, 'slug' => 'asha-live']);
    $alreadyOff = Store::factory()->create(['owner_id' => $merchant->id, 'slug' => 'asha-off']);
    $alreadyOff->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($team)->get(route('platform.index', ['tab' => 'merchants']))->assertInertia(fn ($p) => $p
        ->where('merchants.data', fn ($rows) => collect($rows)->firstWhere('email', 'asha@example.test')['disabled'] === false && collect($rows)->firstWhere('email', 'team@example.test')['protected'] === true));

    $this->patch(route('platform.merchants.status', $merchant), ['status' => 'maybe'])->assertSessionHasErrors('status');
    $this->patch(route('platform.merchants.status', $merchant), ['status' => 'disabled'])->assertRedirect();

    $merchant->refresh();
    expect($merchant->disabled_at)->not->toBeNull()
        ->and($live->refresh()->status)->toBe('suspended')->and($alreadyOff->refresh()->status)->toBe('suspended');

    // They cannot sign in, and are told why.
    auth()->logout();
    $this->post('/login', ['email' => 'asha@example.test', 'password' => 'password'])->assertSessionHasErrors(['email' => 'This account has been turned off. Please contact support.']);
    $this->assertGuest();

    // Someone already signed in is signed out on their next request.
    $this->actingAs($merchant)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();

    // Turned back on: they sign in, and only the store that went offline with them comes back.
    $this->actingAs($team)->patch(route('platform.merchants.status', $merchant), ['status' => 'enabled'])->assertRedirect();
    expect($merchant->refresh()->disabled_at)->toBeNull()->and($live->refresh()->status)->toBe('active')->and($alreadyOff->refresh()->status)->toBe('suspended');

    auth()->logout();
    $this->post('/login', ['email' => 'asha@example.test', 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($merchant);
});

test('the platform team accounts and your own cannot be turned off, and only the team can do it', function () {
    $team = platformTeam();
    $other = User::factory()->create(['email' => 'other@example.test']);
    config(['storefolks.admin_emails' => ['team@example.test', 'other@example.test']]);

    $this->actingAs($team)->patch(route('platform.merchants.status', $team), ['status' => 'disabled'])->assertSessionHasErrors('status');
    $this->patch(route('platform.merchants.status', $other), ['status' => 'disabled'])->assertSessionHasErrors('status');
    expect($team->refresh()->disabled_at)->toBeNull()->and($other->refresh()->disabled_at)->toBeNull();

    $merchant = User::factory()->create();
    $victim = User::factory()->create();
    $this->actingAs($merchant)->patch(route('platform.merchants.status', $victim), ['status' => 'disabled'])->assertNotFound();
    expect($victim->refresh()->disabled_at)->toBeNull();
});
