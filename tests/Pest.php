<?php

use App\Models\Product;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Commerce helpers
|--------------------------------------------------------------------------
*/

/**
 * Create a product with a single default variant for the given store.
 * Money is in paise.
 */
function makeProduct(Store $store, array $product = [], array $variant = []): Product
{
    app(CurrentStore::class)->set($store);

    $model = Product::create(array_merge([
        'title' => 'Linen Kurta',
        'slug' => 'linen-kurta-'.uniqid(),
        'status' => 'active',
        'gst_rate' => 12,
    ], $product));

    $model->variants()->create(array_merge([
        'title' => 'Default Title',
        'price' => 100000,
        'inventory_quantity' => 10,
    ], $variant));

    return $model->load('variants');
}

/** Run as a store owner with a scoped CurrentStore. */
function actingAsOwner(TestCase $test, ?Store $store = null): Store
{
    $store ??= Store::factory()->create(['state' => 'Karnataka']);
    $test->actingAs($store->owner);
    app(CurrentStore::class)->set($store);

    return $store;
}
