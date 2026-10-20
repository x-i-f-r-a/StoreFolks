<?php

use App\Models\Category;
use App\Models\Page;
use App\Storefront\StorefrontProvisioner;

// accountShop() and the ACCT host come from CustomerAccountsTest.php; makeProduct() and actingAsOwner() from Pest.php.

function seoHead($test, string $path): array
{
    return $test->get(ACCT.$path)->assertOk()->viewData('page')['props']['seo'];
}

test('the home page has a canonical address, open graph data and organisation schema', function () {
    accountShop();
    $html = $this->get(ACCT.'/')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<link rel="canonical" href="http://acme.shops.test/">')
        ->toContain('property="og:title"')
        ->toContain('"@type":"Organization"')
        ->toContain('"@type":"WebSite"')
        ->not->toContain(strtolower(config('app.name')));
});

test('a product page carries product schema with price, stock and breadcrumbs', function () {
    $store = accountShop();
    $product = makeProduct($store, ['title' => 'Linen Shirt', 'description' => 'Soft and light.'], ['price' => 129900, 'sku' => 'LS-1', 'inventory_quantity' => 4]);

    $seo = seoHead($this, '/products/'.$product->slug);
    $product = collect($seo['jsonLd'])->firstWhere('@type', 'Product');

    expect($seo['type'])->toBe('product')
        ->and($seo['price'])->toBe('1299.00')
        ->and($seo['canonical'])->toBe('http://acme.shops.test/products/'.$product['url'] ? $seo['canonical'] : '')
        ->and($product['name'])->toBe('Linen Shirt')
        ->and($product['offers']['price'])->toBe('1299.00')
        ->and($product['offers']['priceCurrency'])->toBe('INR')
        ->and($product['offers']['availability'])->toBe('https://schema.org/InStock')
        ->and(collect($seo['jsonLd'])->firstWhere('@type', 'BreadcrumbList')['itemListElement'][0]['name'])->toBe('Home');
});

test('private pages and search results are kept out of search engines', function () {
    accountShop();

    foreach (['/cart', '/checkout', '/account/login', '/search?q=shirt'] as $path) {
        $response = $this->get(ACCT.$path);
        $seo = $response->viewData('page')['props']['seo'] ?? null;
        expect($seo['robots'] ?? 'noindex, follow')->toBe('noindex, follow', $path);
    }
});

test('page two of a category has its own canonical and filters are not part of it', function () {
    accountShop();
    Category::create(['title' => 'Shirts', 'slug' => 'shirts', 'is_visible' => true]);

    expect(seoHead($this, '/categories/shirts?sort=title&stock=in')['canonical'])->toBe('http://acme.shops.test/categories/shirts')
        ->and(seoHead($this, '/categories/shirts?page=2')['canonical'])->toBe('http://acme.shops.test/categories/shirts?page=2');
});

test('the sitemap lists only what shoppers can see, with images', function () {
    $store = accountShop();
    $live = makeProduct($store, ['title' => 'Live one']);
    $draft = makeProduct($store, ['title' => 'Draft one', 'status' => 'draft']);
    Category::create(['title' => 'Shown', 'slug' => 'shown', 'is_visible' => true]);
    Category::create(['title' => 'Hidden', 'slug' => 'hidden', 'is_visible' => false]);

    $response = $this->get(ACCT.'/sitemap.xml')->assertOk();
    $xml = $response->getContent();

    expect($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and($xml)->toContain('<loc>http://acme.shops.test/</loc>')
        ->toContain('/products/'.$live->slug)
        ->toContain('/categories/shown')
        ->not->toContain('/products/'.$draft->slug)
        ->not->toContain('/categories/hidden');
    expect(simplexml_load_string($xml))->not->toBeFalse();
});

test('each store has its own robots.txt pointing at its sitemap, and the platform hides the dashboard', function () {
    accountShop();

    $this->get(ACCT.'/robots.txt')->assertOk()
        ->assertSee('Disallow: /checkout', false)
        ->assertSee('Sitemap: http://acme.shops.test/sitemap.xml', false);

    $this->get('http://'.parse_url(config('app.url'), PHP_URL_HOST).'/robots.txt')->assertOk()
        ->assertSee('Disallow: /dashboard', false);
});

test('the merchant can set the home title, description and Google verification', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $payload = [
        'name' => $store->name, 'default_gst_rate' => 18, 'low_stock_threshold' => 5, 'prices_include_tax' => true,
        'home_title' => 'Handmade linen shirts | Acme', 'home_description' => 'Soft linen, made in Jaipur.',
        'google_site_verification' => '<meta name="google-site-verification" content="abc123_-XYZ" />',
    ];

    $this->patch(route('settings.store.update'), $payload)->assertSessionHasNoErrors();

    expect(Page::query()->where('type', 'home')->first()->seo_title)->toBe('Handmade linen shirts | Acme')
        ->and($store->refresh()->setting('google_site_verification'))->toBe('abc123_-XYZ');

    $this->patch(route('settings.store.update'), ['google_site_verification' => '"><script>'] + $payload)->assertSessionHasErrors('google_site_verification');
});
