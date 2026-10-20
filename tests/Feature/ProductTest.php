<?php

use App\Models\Product;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function productPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Block-print Dupatta',
        'description' => 'Hand block printed.',
        'status' => 'active',
        'gst_rate' => 12,
        'hsn_code' => '6214',
        'tags' => ['cotton', 'summer'],
        'options' => [],
        'variants' => [[
            'price' => 79900,
            'compare_at_price' => 99900,
            'sku' => 'DUP-1',
            'track_inventory' => true,
            'inventory_quantity' => 25,
        ]],
    ], $overrides);
}

test('a product can be created with a default variant and opening stock', function () {
    $store = actingAsOwner($this);

    $this->post(route('products.store'), productPayload())->assertRedirect();

    $product = Product::query()->first();

    expect($product->slug)->toBe('block-print-dupatta')
        ->and($product->store_id)->toBe($store->id)
        ->and($product->variants)->toHaveCount(1)
        ->and($product->variants[0]->title)->toBe('Default Title')
        ->and($product->variants[0]->inventory_quantity)->toBe(25)
        ->and($product->variants[0]->price)->toBe(79900);

    $this->assertDatabaseHas('inventory_adjustments', ['variant_id' => $product->variants[0]->id, 'reason' => 'initial', 'delta' => 25]);
});

test('variants are built from options and synced on update', function () {
    actingAsOwner($this);

    $this->post(route('products.store'), productPayload([
        'options' => [['name' => 'Size', 'values' => ['S', 'M']]],
        'variants' => [
            ['option1' => 'S', 'price' => 1000, 'inventory_quantity' => 3],
            ['option1' => 'M', 'price' => 1200, 'inventory_quantity' => 4],
        ],
    ]));

    $product = Product::query()->with('variants')->first();
    expect($product->variants->pluck('title')->all())->toBe(['S', 'M']);

    $keep = $product->variants[0];
    $this->put(route('products.update', $product), productPayload([
        'options' => [['name' => 'Size', 'values' => ['S']]],
        'variants' => [['id' => $keep->id, 'option1' => 'S', 'price' => 1500, 'inventory_quantity' => 9]],
    ]))->assertSessionHasNoErrors();

    $product->refresh()->load('variants');
    expect($product->variants)->toHaveCount(1)
        ->and($product->variants[0]->id)->toBe($keep->id)
        ->and($product->variants[0]->price)->toBe(1500)
        ->and($product->variants[0]->inventory_quantity)->toBe(9);
});

test('product images upload to the configured media disk and can be removed', function () {
    Storage::fake('public');
    actingAsOwner($this);

    $this->post(route('products.store'), productPayload([
        'images' => [UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'), UploadedFile::fake()->create('b.png', 100, 'image/png')],
    ]));

    $product = Product::query()->with('images')->first();
    expect($product->images)->toHaveCount(2);
    Storage::disk('public')->assertExists($product->images[0]->path);

    $path = $product->images[0]->path;
    $this->delete(route('products.images.destroy', [$product, $product->images[0]]))->assertRedirect();

    Storage::disk('public')->assertMissing($path);
    expect($product->images()->count())->toBe(1);
});

test('non-image uploads are rejected', function () {
    Storage::fake('public');
    actingAsOwner($this);

    $this->post(route('products.store'), productPayload([
        'images' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')],
    ]))->assertSessionHasErrors('images.0');
});

test('product input is validated', function (array $overrides, string $field) {
    actingAsOwner($this);

    $this->post(route('products.store'), productPayload($overrides))->assertSessionHasErrors($field);
})->with([
    'no title' => [['title' => ''], 'title'],
    'bad status' => [['status' => 'nope'], 'status'],
    'bad gst rate' => [['gst_rate' => 7], 'gst_rate'],
    'bad hsn' => [['hsn_code' => 'ABC'], 'hsn_code'],
    'no variants' => [['variants' => []], 'variants'],
    'negative price' => [['variants' => [['price' => -5]]], 'variants.0.price'],
]);

test('duplicate titles get unique slugs', function () {
    actingAsOwner($this);

    $this->post(route('products.store'), productPayload());
    $this->post(route('products.store'), productPayload());

    expect(Product::query()->pluck('slug')->sort()->values()->all())->toBe(['block-print-dupatta', 'block-print-dupatta-2']);
});

test('the product list filters by search and status', function () {
    $store = actingAsOwner($this);
    makeProduct($store, ['title' => 'Red Saree', 'status' => 'active']);
    makeProduct($store, ['title' => 'Blue Shirt', 'status' => 'draft']);

    $this->get(route('products.index', ['q' => 'saree']))
        ->assertInertia(fn ($p) => $p->has('products.data', 1)->where('products.data.0.title', 'Red Saree'));

    $this->get(route('products.index', ['status' => 'draft']))
        ->assertInertia(fn ($p) => $p->has('products.data', 1)->where('products.data.0.title', 'Blue Shirt'));
});

test('bulk actions update product status', function () {
    $store = actingAsOwner($this);
    $a = makeProduct($store);
    $b = makeProduct($store);

    $this->post(route('products.bulk'), ['ids' => [$a->id, $b->id], 'action' => 'archived'])->assertRedirect();

    expect(Product::query()->where('status', 'archived')->count())->toBe(2);
});

test('one store cannot see or modify another stores products', function () {
    $mine = actingAsOwner($this);
    $theirs = Store::factory()->create();
    $foreign = makeProduct($theirs, ['title' => 'Secret']);
    // Back to my store.
    app(CurrentStore::class)->set($mine);

    $this->get(route('products.edit', $foreign))->assertNotFound();
    $this->put(route('products.update', $foreign), productPayload())->assertNotFound();
    $this->delete(route('products.destroy', $foreign))->assertNotFound();

    $this->get(route('products.index'))->assertInertia(fn ($p) => $p->has('products.data', 0));
    expect(Product::withoutGlobalScopes()->count())->toBe(1);
});
