<?php

use App\Models\Store;
use App\Models\User;

function onboardingPayload(array $overrides = []): array
{
    return array_merge([
        'selling_stage' => 'social',
        'category' => 'fashion',
        'revenue_band' => 'under_50k',
        'name' => 'Kora & Co.',
        'slug' => 'kora-co',
    ], $overrides);
}

test('guests cannot access onboarding', function () {
    $this->get(route('onboarding.show'))->assertRedirect(route('login'));
});

test('users without a store are sent to onboarding from the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('onboarding.show'));
});

test('onboarding page renders for users without a store', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('onboarding.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('onboarding'));
});

test('onboarded users skip the onboarding page', function () {
    $store = Store::factory()->create();

    $this->actingAs($store->owner)
        ->get(route('onboarding.show'))
        ->assertRedirect(route('dashboard'));
});

test('a user can create a store through onboarding', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('onboarding.store'), onboardingPayload([
            'phone' => '9876543210',
            'gstin' => '27aaaaa0000a1z5',
            'state' => 'Maharashtra',
            'pincode' => '400001',
        ]))
        ->assertRedirect(route('dashboard'));

    $store = $user->stores()->first();

    expect($store)->not->toBeNull()
        ->and($store->slug)->toBe('kora-co')
        ->and($store->gstin)->toBe('27AAAAA0000A1Z5')
        ->and($store->currency)->toBe('INR')
        ->and($store->onboarded_at)->not->toBeNull();
});

test('business details are optional', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('onboarding.store'), onboardingPayload())
        ->assertSessionHasNoErrors();

    expect($user->stores()->count())->toBe(1);
});

test('onboarding validates its input', function (array $overrides, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('onboarding.store'), onboardingPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'bad slug' => [['slug' => 'Bad Slug!'], 'slug'],
    'reserved slug' => [['slug' => 'admin'], 'slug'],
    'bad category' => [['category' => 'nope'], 'category'],
    'bad phone' => [['phone' => '12345'], 'phone'],
    'bad gstin' => [['gstin' => 'ABC'], 'gstin'],
    'bad pincode' => [['pincode' => '0123'], 'pincode'],
    'bad state' => [['state' => 'Atlantis'], 'state'],
]);

test('store slugs must be unique', function () {
    Store::factory()->create(['slug' => 'kora-co']);

    $this->actingAs(User::factory()->create())
        ->post(route('onboarding.store'), onboardingPayload())
        ->assertSessionHasErrors('slug');
});

test('a user cannot create a second store through onboarding', function () {
    $store = Store::factory()->create();

    $this->actingAs($store->owner)
        ->post(route('onboarding.store'), onboardingPayload())
        ->assertRedirect(route('dashboard'));

    expect($store->owner->stores()->count())->toBe(1);
});

test('the current store is shared with the dashboard', function () {
    $store = Store::factory()->create(['slug' => 'demo']);

    $this->actingAs($store->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('store.slug', 'demo'));
});
