<?php

use App\Models\Store;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users with a store can visit the dashboard', function () {
    $store = Store::factory()->create();
    $this->actingAs($store->owner);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});
