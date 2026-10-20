<?php

use App\Models\Category;
use App\Models\StoreTheme;
use App\Storefront\SectionDataLoader;
use App\Storefront\StorefrontProvisioner;

function menuWith(array $links, array $columns = []): StoreTheme
{
    $theme = StoreTheme::query()->first();

    foreach (['regions', 'draft_regions'] as $column) {
        $regions = $theme->regions;
        $regions['header']['props']['links'] = $links;
        $regions['footer']['props']['columns'] = $columns;
        $theme->{$column} = $regions;
    }

    $theme->save();

    return $theme;
}

test('deleting a category removes every menu link to it, live and draft', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $gone = Category::create(['title' => 'Old', 'slug' => 'old', 'is_visible' => true]);
    $kept = Category::create(['title' => 'Kept', 'slug' => 'kept', 'is_visible' => true]);

    menuWith([
        ['label' => 'Home', 'link' => ['kind' => 'home']],
        ['label' => 'Old', 'link' => ['kind' => 'category', 'id' => $gone->id]],
        // The editor sometimes stores ids as strings.
        ['label' => 'Old again', 'link' => ['kind' => 'category', 'id' => (string) $gone->id]],
        ['label' => 'Shop', 'link' => ['kind' => 'category', 'id' => $gone->id], 'children' => [
            ['label' => 'Kept', 'link' => ['kind' => 'category', 'id' => $kept->id]],
            ['label' => 'Old child', 'link' => ['kind' => 'category', 'id' => $gone->id]],
        ]],
    ], [['title' => 'Browse', 'links' => [
        ['label' => 'Old', 'link' => ['kind' => 'category', 'id' => $gone->id]],
        ['label' => 'Kept', 'link' => ['kind' => 'category', 'id' => $kept->id]],
    ]]]);

    $this->delete(route('categories.destroy', $gone))->assertRedirect();

    $theme = StoreTheme::query()->first();

    foreach (['regions', 'draft_regions'] as $column) {
        $links = $theme->{$column}['header']['props']['links'];
        expect(collect($links)->pluck('label')->all())->toBe(['Home', 'Shop'])
            ->and(collect($links[1]['children'])->pluck('label')->all())->toBe(['Kept'])
            ->and($links[1]['link']['kind'])->not->toBe('category')
            ->and(collect($theme->{$column}['footer']['props']['columns'][0]['links'])->pluck('label')->all())->toBe(['Kept']);
    }
});

test('deleting a product removes menu links to it', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $product = makeProduct($store);

    menuWith([
        ['label' => 'Home', 'link' => ['kind' => 'home']],
        ['label' => 'Hero product', 'link' => ['kind' => 'product', 'id' => $product->id]],
    ]);

    $this->delete(route('products.destroy', $product))->assertRedirect();

    expect(collect(StoreTheme::query()->first()->regions['header']['props']['links'])->pluck('label')->all())->toBe(['Home']);
});

test('blocks pointing at deleted categories or products fall back instead of going blank', function () {
    $store = actingAsOwner($this);
    $shirts = Category::create(['title' => 'Shirts', 'slug' => 'shirts', 'is_visible' => true]);
    $product = makeProduct($store, ['title' => 'Linen Shirt']);

    $data = app(SectionDataLoader::class)->load([
        ['id' => 'tiles', 'type' => 'collection_list', 'props' => ['source' => 'selected', 'category_ids' => [999999]]],
        ['id' => 'picked', 'type' => 'product_grid', 'variant' => 'grid', 'props' => ['source' => 'selected', 'product_ids' => [999999]]],
        ['id' => 'bycat', 'type' => 'product_grid', 'variant' => 'grid', 'props' => ['source' => 'category', 'category_id' => 999999]],
    ]);

    expect(collect($data['tiles']['categories'])->pluck('title')->all())->toBe(['Shirts'])
        ->and(collect($data['picked']['products'])->pluck('title')->all())->toBe(['Linen Shirt'])
        ->and(collect($data['bycat']['products'])->pluck('title')->all())->toBe(['Linen Shirt']);

    // A choice that still exists is respected.
    $data = app(SectionDataLoader::class)->load([
        ['id' => 'tiles', 'type' => 'collection_list', 'props' => ['source' => 'selected', 'category_ids' => [$shirts->id]]],
        ['id' => 'picked', 'type' => 'product_grid', 'variant' => 'grid', 'props' => ['source' => 'selected', 'product_ids' => [$product->id]]],
    ]);
    expect($data['tiles']['categories'])->toHaveCount(1)->and($data['picked']['products'])->toHaveCount(1);
});
