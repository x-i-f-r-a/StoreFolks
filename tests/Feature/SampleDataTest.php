<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Storefront\Demo\DemoArt;
use App\Storefront\Demo\DemoCatalog;
use App\Storefront\Demo\DemoData;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeCatalog;
use App\Support\Media;

function demoStore($test): Store
{
    $store = actingAsOwner($test, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme', 'category' => 'fashion']));
    app(StorefrontProvisioner::class)->ensure($store);

    return $store;
}

test('every catalogue draws a picture for each product and has valid prices and options', function (string $key) {
    $data = DemoCatalog::for($key);

    expect($data['categories'])->toHaveCount(3);

    foreach ($data['categories'] as [$title, $blurb, $items]) {
        expect($items)->toHaveCount(4);

        foreach ($items as [$name, $price, $compare, $kind, $options]) {
            expect($price)->toBeInt()->toBeGreaterThan(0)
                ->and($compare === null || $compare > $price)->toBeTrue("$name compare-at must be above price")
                ->and(in_array($kind, DemoArt::kinds(), true))->toBeTrue("$name has an unknown shape")
                ->and($options === null || count($options) === 1)->toBeTrue('one option per sample product');
        }
    }

    expect(in_array($data['gst'], config('storefolks.gst_rates'), true))->toBeTrue();
})->with(array_keys(ThemeCatalog::CATEGORIES));

test('art is well formed svg for every shape', function (string $kind) {
    foreach ([DemoArt::product($kind, ['#fff', '#eee', '#336699']), DemoArt::product($kind, ['#fff', '#eee', '#336699'], 1)] as $svg) {
        $xml = simplexml_load_string($svg);
        expect($xml)->not->toBeFalse();
    }
})->with(DemoArt::kinds());

test('installing adds flagged products, categories, images and menu links, and removing leaves the merchant products alone', function () {
    $store = demoStore($this);
    $mine = Product::create(['title' => 'My own', 'slug' => 'my-own', 'status' => 'active', 'gst_rate' => 18]);

    $demo = app(DemoData::class);
    $demo->install($store, 'fashion');

    expect(Product::query()->where('is_demo', true)->count())->toBe(12)
        ->and(Category::query()->where('is_demo', true)->count())->toBe(3);

    $product = Product::query()->where('is_demo', true)->with(['images', 'variants'])->first();
    // Sample products ship with a real photo (public/demo-photos), one per product.
    expect($product->images)->toHaveCount(1)
        ->and($product->images[0]->path)->toEndWith('.webp')
        ->and($product->variants->first()->price)->toBeGreaterThan(0)
        ->and(Media::disk()->exists($product->images[0]->path))->toBeTrue()
        ->and(Category::query()->where('is_demo', true)->first()->image_path)->not->toBeNull();

    // Installing twice does not duplicate.
    $demo->install($store, 'fashion');
    expect(Product::query()->where('is_demo', true)->count())->toBe(12);

    $demo->remove($store);

    expect(Product::query()->count())->toBe(1)->and(Product::query()->first()->id)->toBe($mine->id)
        ->and(Category::query()->count())->toBe(0)
        ->and($demo->installed())->toBeFalse()
        ->and(Media::disk()->exists($product->images[0]->path))->toBeFalse();
});

test('placeholder pictures show the photo made for the theme, with or without sample data', function () {
    $store = demoStore($this);

    $this->get('http://acme.shops.test/')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.sections.0.props.image.url', '/demo-photos/fashion/hero.webp'));

    // Another kind of theme brings its own photos.
    StoreTheme::query()->update(['theme_slug' => 'voltage']);
    expect(DemoData::placeholderUrl($store, 'hero'))->toBe('/demo-photos/electronics/hero.webp')
        ->and(DemoData::placeholderUrl($store, 'story'))->toBe('/demo-photos/electronics/story.webp')
        ->and(DemoData::placeholderUrl($store, '../x'))->toBeNull()
        ->and(DemoData::placeholderUrl(null, 'hero'))->toBeNull();
});

test('the online store page says whether samples are installed', function () {
    demoStore($this);

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('sampleInstalled', false));
    $this->post(route('online-store.sample.install'));
    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('sampleInstalled', true));
});
