<?php

use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Platform\Apps\AppManifest;
use App\Packages\InvalidPackage;
use App\Storefront\Demo\DemoData;
use App\Support\CurrentStore;
use Illuminate\Routing\Middleware\ThrottleRequests;

const DEMO = 'http://demo-aurora.shops.test';

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

test('a demo store is built per theme with sample content, and runs again without duplicating', function () {
    $this->artisan('storefolks:demo-stores', ['theme' => 'aurora'])->assertSuccessful();
    $this->artisan('storefolks:demo-stores', ['theme' => 'aurora'])->assertSuccessful();

    $store = Store::query()->where('slug', 'demo-aurora')->firstOrFail();
    expect(Store::query()->where('slug', 'demo-aurora')->count())->toBe(1)->and($store->setting('demo_store'))->toBeTrue();

    app(CurrentStore::class)->set($store);
    expect(Product::query()->count())->toBe(12)->and(Product::query()->where('tags', 'like', '%bestseller%')->count())->toBe(3);

    $this->get(DEMO.'/')->assertOk()->assertInertia(fn ($p) => $p
        ->where('widgets', fn ($w) => collect($w)->pluck('type')->contains('demo_notice') && collect($w)->pluck('type')->contains('rewards_pill'))
        ->where('apps.wishlist.ids', []));
    $this->get(DEMO.'/products/'.Product::query()->first()->slug)->assertInertia(fn ($p) => $p->has('context.product.offers', 4));
});

test('a demo store is hidden from search engines and cannot take orders or save anything', function () {
    $this->artisan('storefolks:demo-stores', ['theme' => 'aurora'])->assertSuccessful();
    $store = Store::query()->where('slug', 'demo-aurora')->firstOrFail();
    app(CurrentStore::class)->set($store);
    $variant = Product::query()->first()->variants()->first();

    $this->get(DEMO.'/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
    $this->get(DEMO.'/')->assertSee('<meta name="robots" content="noindex, follow">', false);

    // Looking around and filling a cart works.
    $this->post(DEMO.'/cart/add', ['variant_id' => $variant->id, 'quantity' => 1])->assertRedirect();
    $this->get(DEMO.'/cart')->assertInertia(fn ($p) => $p->where('context.cart.count', 1));

    // Nothing else is saved.
    $this->post(DEMO.'/checkout', ['name' => 'A B', 'email' => 'a@example.com', 'phone' => '9876543210', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001', 'payment_method' => 'cod'])
        ->assertSessionHasErrors('cart');
    $this->post(DEMO.'/newsletter', ['email' => 'x@example.com'])->assertRedirect();
    $this->post(DEMO.'/account/register', ['name' => 'Spam', 'email' => 's@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])->assertRedirect();

    expect(Order::query()->count())->toBe(0)->and(NewsletterSubscriber::query()->count())->toBe(0)
        ->and(\App\Models\Customer::query()->count())->toBe(0);
});

test('only the platforms own themes get a demo store, and the demo address cannot be claimed', function () {
    $this->artisan('storefolks:demo-stores', ['theme' => 'nope'])->assertFailed();

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('onboarding.store'), [
        'selling_stage' => array_key_first(config('storefolks.onboarding.selling_stages')), 'category' => 'fashion',
        'revenue_band' => array_key_first(config('storefolks.onboarding.revenue_bands')), 'name' => 'Sneaky', 'slug' => 'demo-aurora',
    ])->assertSessionHasErrors('slug');
});

test('a new store starts with a search title and description for its home page', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('onboarding.store'), [
        'selling_stage' => array_key_first(config('storefolks.onboarding.selling_stages')), 'category' => 'fashion',
        'revenue_band' => array_key_first(config('storefolks.onboarding.revenue_bands')), 'name' => 'Linen Lane', 'slug' => 'linen-lane',
    ])->assertSessionHasNoErrors();

    $store = Store::query()->where('slug', 'linen-lane')->firstOrFail();
    app(CurrentStore::class)->set($store);
    $home = Page::query()->where('type', 'home')->firstOrFail();

    expect($home->seo_title)->toBe('Linen Lane - Fashion & apparel online')->and($home->seo_description)->toContain('Linen Lane')->toContain('delivery across India')
        ->and(mb_strlen($home->seo_description))->toBeLessThanOrEqual(160);

    $this->get('http://linen-lane.shops.test/sitemap.xml')->assertOk()->assertSee('http://linen-lane.shops.test/', false);
    $this->get('http://linen-lane.shops.test/robots.txt')->assertOk()->assertSee('Sitemap: http://linen-lane.shops.test/sitemap.xml', false);
});

test('gallery placeholders show different photos of the stores kind, and an app block needs three layouts', function () {
    $store = Store::factory()->create(['slug' => 'acme', 'category' => 'fashion']);
    app(CurrentStore::class)->set($store);

    $e1 = DemoData::placeholderUrl($store, 'extra1');
    $e2 = DemoData::placeholderUrl($store, 'extra2');
    expect($e1)->toEndWith('/extra1.webp')->and($e2)->toEndWith('/extra2.webp')->and(DemoData::placeholderUrl($store, 'extra9'))->toContain('/extra');

    $a = DemoData::placeholderUrl($store, 'product2');
    $b = DemoData::placeholderUrl($store, 'product5');
    expect($a)->toStartWith('/demo-photos/')->and($b)->toStartWith('/demo-photos/')->and($a)->not->toBe($b)
        ->and($a)->not->toContain('hero')->not->toContain('extra')->and(DemoData::placeholderUrl($store, 'product99'))->toBeString()->and(DemoData::placeholderUrl($store, 'bad/../key'))->toBeNull();

    $base = ['id' => 'acme-thing', 'name' => 'Thing', 'version' => '1.0.0', 'default' => 'off', 'entry' => 'App\\Apps\\Acme\\ThingApp'];
    expect(fn () => AppManifest::validate($base + ['blocks' => ['thing' => ['one', 'two']]]))->toThrow(InvalidPackage::class, 'at least 3 layouts');
    expect(AppManifest::validate($base + ['blocks' => ['thing' => ['one', 'two', 'three']]])['blocks'])->toHaveKey('thing');
});
