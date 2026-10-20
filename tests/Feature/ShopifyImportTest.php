<?php

use App\Apps\ShopifyImport\Jobs\RunImport;
use App\Apps\ShopifyImport\Mapper;
use App\Apps\ShopifyImport\Models\ImportRun;
use App\Apps\ShopifyImport\ShopifyClient;
use App\Jobs\DownloadProductImage;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const SHOP = 'acme-india.myshopify.com';

function shopifyStore($test, array $settings = []): Store
{
    $store = actingAsOwner($test, Store::factory()->create(['state' => 'Karnataka']));
    $apps = app(AppInstaller::class);
    $apps->enable($store, 'shopify-import');
    $apps->saveSettings($store, 'shopify-import', $settings + ['store_domain' => 'https://'.SHOP.'/admin', 'access_token' => 'shpat_x']);

    return $store;
}

function shopifyProducts(): array
{
    return [[
        'id' => 1, 'title' => 'Block-print Kurta', 'handle' => 'block-print-kurta', 'body_html' => '<p>Hand printed.</p>', 'vendor' => 'Kora', 'product_type' => 'Kurta', 'tags' => 'cotton, summer', 'status' => 'active',
        'options' => [['name' => 'Size', 'position' => 1]],
        'variants' => [
            ['id' => 11, 'option1' => 'S', 'sku' => 'KUR-S', 'price' => '1299.00', 'compare_at_price' => '1599.00', 'grams' => 300, 'inventory_management' => 'shopify', 'inventory_policy' => 'deny', 'inventory_quantity' => 10, 'requires_shipping' => true],
            ['id' => 12, 'option1' => 'M', 'sku' => 'KUR-M', 'price' => '1299.00', 'grams' => 300, 'inventory_management' => 'shopify', 'inventory_policy' => 'deny', 'inventory_quantity' => 4, 'requires_shipping' => true],
        ],
        'images' => [['src' => 'https://cdn.shopify.com/a.jpg', 'position' => 1, 'alt' => 'Front'], ['src' => 'https://cdn.shopify.com/b.jpg', 'position' => 2, 'alt' => null], ['src' => 'https://cdn.shopify.com/c.jpg', 'position' => 3, 'alt' => null]],
    ]];
}

function shopifyOrder(array $over = []): array
{
    return array_replace([
        'id' => 9001, 'name' => '#1001', 'order_number' => 1001, 'created_at' => '2026-01-05T10:00:00+05:30', 'email' => 'asha@example.com', 'phone' => '+91 98765 43210',
        'financial_status' => 'paid', 'fulfillment_status' => 'fulfilled', 'currency' => 'INR', 'taxes_included' => true,
        'total_line_items_price' => '2598.00', 'total_discounts' => '100.00', 'total_price' => '2498.00', 'total_tax' => '267.64',
        'total_shipping_price_set' => ['shop_money' => ['amount' => '0.00']], 'payment_gateway_names' => ['Cash on Delivery (COD)'],
        'discount_codes' => [['code' => 'WELCOME']], 'shipping_lines' => [['title' => 'Standard']], 'tags' => 'vip', 'note' => 'Gift wrap',
        'shipping_address' => ['name' => 'Asha Rao', 'address1' => '12 MG Road', 'city' => 'Bengaluru', 'province' => 'Karnataka', 'zip' => '560001', 'phone' => '9876543210'],
        'line_items' => [['title' => 'Block-print Kurta', 'variant_title' => 'S', 'sku' => 'KUR-S', 'quantity' => 2, 'price' => '1299.00', 'fulfillable_quantity' => 0,
            'discount_allocations' => [['amount' => '100.00']], 'tax_lines' => [['title' => 'CGST', 'rate' => 0.06, 'price' => '133.82'], ['title' => 'SGST', 'rate' => 0.06, 'price' => '133.82']]]],
    ], $over);
}

function fakeShopify(array $orders = []): void
{
    Http::fake([
        SHOP.'/admin/api/*/shop.json' => Http::response(['shop' => ['name' => 'Acme India']]),
        SHOP.'/admin/api/*/custom_collections.json*' => Http::response(['custom_collections' => [['id' => 100, 'title' => 'Kurtas']]]),
        SHOP.'/admin/api/*/smart_collections.json*' => Http::response(['smart_collections' => []]),
        SHOP.'/admin/api/*/collects.json*' => Http::response(['collects' => [['product_id' => 1, 'collection_id' => 100]]]),
        SHOP.'/admin/api/*/products.json*' => Http::response(['products' => shopifyProducts()]),
        SHOP.'/admin/api/*/customers.json*' => Http::response(['customers' => [['id' => 5, 'email' => 'Asha@Example.com', 'first_name' => 'Asha', 'last_name' => 'Rao', 'phone' => '+919876543210', 'tags' => 'vip', 'note' => 'Loyal', 'email_marketing_consent' => ['state' => 'subscribed'],
            'default_address' => ['address1' => '12 MG Road', 'city' => 'Bengaluru', 'province' => 'Karnataka', 'province_code' => 'KA', 'zip' => '560001']]]]),
        SHOP.'/admin/api/*/orders.json*' => Http::response(['orders' => $orders]),
    ]);
}

function runShopifyImport(Store $store, array $steps = ['products', 'customers', 'orders'], bool $update = false): ImportRun
{
    $run = ImportRun::query()->create(['steps' => $steps, 'update_existing' => $update]);
    app()->call([new RunImport($store->id, $run->id), 'handle']);

    return $run->fresh();
}

test('the Shopify address is cleaned, and only a myshopify address is ever called', function () {
    expect(ShopifyClient::cleanDomain(' https://Acme-India.myshopify.com/admin/products '))->toBe(SHOP)
        ->and(ShopifyClient::validDomain(SHOP))->toBeTrue()
        ->and(ShopifyClient::validDomain('evil.test'))->toBeFalse()
        ->and(ShopifyClient::validDomain('acme.myshopify.com.evil.test'))->toBeFalse()
        ->and(fn () => new ShopifyClient('169.254.169.254', 'x'))->toThrow(App\Apps\ShopifyImport\ShopifyFailed::class);
});

test('products arrive with variants, collections as categories, and pictures queued for download', function () {
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this);
    fakeShopify();

    $run = runShopifyImport($store, ['products']);

    $product = Product::query()->where('slug', 'block-print-kurta')->with('variants', 'categories')->firstOrFail();
    expect($run->status)->toBe('done')->and($run->progress['products']['created'])->toBe(1)
        ->and($product->title)->toBe('Block-print Kurta')->and($product->variants)->toHaveCount(2)
        ->and($product->variants->firstWhere('sku', 'KUR-S')->price)->toBe(129900)->and($product->variants->firstWhere('sku', 'KUR-S')->compare_at_price)->toBe(159900)
        ->and($product->variants->firstWhere('sku', 'KUR-M')->inventory_quantity)->toBe(4)
        ->and($product->categories->pluck('title')->all())->toBe(['Kurtas']);
    Bus::assertDispatchedTimes(DownloadProductImage::class, 3);
});

test('running the import again adds nothing twice, and update existing refreshes', function () {
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this);
    fakeShopify([shopifyOrder()]);

    runShopifyImport($store);
    $again = runShopifyImport($store);

    expect(Product::query()->count())->toBe(1)->and(Customer::query()->count())->toBe(1)->and(Order::query()->count())->toBe(1)
        ->and($again->progress['products']['skipped'])->toBe(1)->and($again->progress['orders']['skipped'])->toBe(1);

    $updated = runShopifyImport($store, ['products'], update: true);
    expect($updated->progress['products']['updated'])->toBe(1)->and(Product::query()->count())->toBe(1);
});

test('customers arrive with their address and marketing choice', function () {
    $store = shopifyStore($this);
    fakeShopify();

    runShopifyImport($store, ['customers']);

    $c = Customer::query()->with('addresses')->firstOrFail();
    expect($c->email)->toBe('asha@example.com')->and($c->phone)->toBe('9876543210')->and($c->accepts_marketing)->toBeTrue()
        ->and($c->addresses->first()->pincode)->toBe('560001')->and($c->addresses->first()->state)->toBe('Karnataka');
});

test('past orders arrive as history: right money, states and numbers, no stock change, no emails', function () {
    Illuminate\Support\Facades\Mail::fake();
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this);
    fakeShopify([shopifyOrder(['id' => 9002, 'name' => '#1002', 'created_at' => '2026-02-01T10:00:00+05:30', 'financial_status' => 'pending', 'fulfillment_status' => null, 'payment_gateway_names' => ['razorpay']]), shopifyOrder()]);
    runShopifyImport($store, ['products', 'customers']);
    $stock = fn () => App\Models\ProductVariant::query()->where('sku', 'KUR-S')->value('inventory_quantity');
    $before = $stock();

    $run = runShopifyImport($store, ['orders']);

    $orders = Order::query()->orderBy('number')->get();
    expect($run->progress['orders']['created'])->toBe(2)->and($orders)->toHaveCount(2);
    [$first, $second] = [$orders[0], $orders[1]];

    expect($first->notes)->toContain('#1001')->and($first->tags)->toContain('shopify:#1001')->and($first->placed_at->toDateString())->toBe('2026-01-05')
        ->and($first->total)->toBe(249800)->and($first->subtotal)->toBe(259800)->and($first->discount_total)->toBe(10000)->and($first->tax_total)->toBe(26764)
        ->and($first->payment_method)->toBe('cod')->and($first->payment_status)->toBe('paid')->and($first->fulfillment_status)->toBe('fulfilled')->and($first->status)->toBe('closed')
        ->and($first->discount_code)->toBe('WELCOME')->and($first->shipping_address['pincode'])->toBe('560001')->and($first->phone)->toBe('9876543210')
        ->and($first->source)->toBe('shopify_import')->and($first->customer_id)->toBe(Customer::query()->value('id'))
        ->and($second->payment_status)->toBe('pending')->and($second->payment_method)->toBe('razorpay')->and($second->status)->toBe('open')->and($second->number)->toBe($first->number + 1);

    $item = $first->items()->first();
    expect($item->quantity)->toBe(2)->and($item->price)->toBe(129900)->and($item->discount)->toBe(10000)->and($item->tax_rate)->toBe(6)->and($item->fulfilled_quantity)->toBe(2)
        ->and($item->variant_id)->not->toBeNull();

    expect($stock())->toBe($before);
    Illuminate\Support\Facades\Mail::assertNothingQueued();
});

test('cancelled and refunded orders keep their states', function () {
    $store = shopifyStore($this);
    fakeShopify([
        shopifyOrder(['id' => 1, 'name' => '#1', 'cancelled_at' => '2026-01-06T10:00:00+05:30', 'cancel_reason' => 'customer', 'financial_status' => 'voided', 'fulfillment_status' => null]),
        shopifyOrder(['id' => 2, 'name' => '#2', 'financial_status' => 'refunded']),
    ]);

    runShopifyImport($store, ['orders']);

    expect(Order::query()->where('notes', 'like', '%#1%')->first()->status)->toBe('cancelled');
    $refunded = Order::query()->where('import_ref', 'shopify:'.SHOP.':2')->first();
    expect($refunded->payment_status)->toBe('refunded')->and($refunded->refunded_total)->toBe($refunded->total);
});

test('a refused token ends the import with a plain message and changes nothing', function () {
    $store = shopifyStore($this);
    Http::fake([SHOP.'/*' => Http::response(['errors' => 'Invalid API key or access token'], 401)]);

    $run = runShopifyImport($store);

    expect($run->status)->toBe('failed')->and($run->error)->toContain('did not accept the access token')->and(Product::query()->count())->toBe(0);
});

test('a missing permission is named, and one failing step does not stop the others', function () {
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this);
    Http::fake([
        SHOP.'/admin/api/*/shop.json' => Http::response(['shop' => ['name' => 'A']]),
        SHOP.'/admin/api/*/orders.json*' => Http::response(['errors' => '[API] This action requires merchant approval for read_orders scope.'], 403),
        SHOP.'/admin/api/*/custom_collections.json*' => Http::response(['custom_collections' => []]),
        SHOP.'/admin/api/*/smart_collections.json*' => Http::response(['smart_collections' => []]),
        SHOP.'/admin/api/*/collects.json*' => Http::response(['collects' => []]),
        SHOP.'/admin/api/*/products.json*' => Http::response(['products' => shopifyProducts()]),
    ]);

    $run = runShopifyImport($store, ['products', 'orders']);

    expect($run->status)->toBe('done')->and($run->progress['products']['created'])->toBe(1)->and($run->error)->toContain('Orders:')->toContain('read_orders');
});

test('pages are followed only while they stay on the store address', function () {
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this);
    $second = ['id' => 2, 'title' => 'Second', 'handle' => 'second', 'status' => 'active', 'options' => [['name' => 'Title', 'position' => 1]], 'variants' => [['option1' => 'Default Title', 'price' => '10.00']], 'images' => []];
    Http::fake([
        SHOP.'/admin/api/*/shop.json' => Http::response(['shop' => ['name' => 'A']]),
        SHOP.'/admin/api/*/custom_collections.json*' => Http::response(['custom_collections' => []]),
        SHOP.'/admin/api/*/smart_collections.json*' => Http::response(['smart_collections' => []]),
        SHOP.'/admin/api/*/collects.json*' => Http::response(['collects' => []]),
        SHOP.'/admin/api/*/products.json?*page_info=two*' => Http::response(['products' => [$second]]),
        SHOP.'/admin/api/*/products.json*' => Http::response(['products' => shopifyProducts()], 200, ['Link' => '<https://'.SHOP.'/admin/api/2025-10/products.json?limit=250&page_info=two>; rel="next"']),
        'evil.test/*' => Http::response(['products' => []]),
    ]);

    runShopifyImport($store, ['products']);
    expect(Product::query()->count())->toBe(2);

    Product::query()->delete();
    Http::fake([
        SHOP.'/admin/api/*/shop.json' => Http::response(['shop' => ['name' => 'A']]),
        SHOP.'/admin/api/*/custom_collections.json*' => Http::response(['custom_collections' => []]),
        SHOP.'/admin/api/*/smart_collections.json*' => Http::response(['smart_collections' => []]),
        SHOP.'/admin/api/*/collects.json*' => Http::response(['collects' => []]),
        SHOP.'/admin/api/*/products.json*' => Http::response(['products' => shopifyProducts()], 200, ['Link' => '<https://evil.test/steal?page_info=x>; rel="next"']),
    ]);
    runShopifyImport($store, ['products']);

    Http::assertNotSent(fn ($r) => str_contains($r->url(), 'evil.test'));
});

test('Dev Dashboard credentials are exchanged for a token', function () {
    Bus::fake([DownloadProductImage::class]);
    $store = shopifyStore($this, ['access_token' => '', 'client_id' => 'cid', 'client_secret' => 'csecret']);
    fakeShopify();
    Http::fake([SHOP.'/admin/oauth/access_token' => Http::response(['access_token' => 'minted'])] + []);

    $run = runShopifyImport($store, ['customers']);

    expect($run->status)->toBe('done');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/admin/oauth/access_token') && $r['grant_type'] === 'client_credentials' && $r['client_id'] === 'cid');
});

test('the import page asks for connection first, starts a run, and refuses a second at once', function () {
    Queue::fake();
    $store = actingAsOwner($this);
    app(AppInstaller::class)->enable($store, 'shopify-import');

    $this->get(route('shopify-import.show'))->assertInertia(fn ($p) => $p->component('apps/shopify-import/index')->where('connected', false));

    app(AppInstaller::class)->saveSettings($store, 'shopify-import', ['store_domain' => SHOP, 'access_token' => 'shpat_x']);
    fakeShopify();
    $this->get(route('shopify-import.show'))->assertInertia(fn ($p) => $p->where('connected', true)->where('domain', SHOP));

    $this->post(route('shopify-import.start'), ['steps' => ['products', 'orders']])->assertSessionHasNoErrors();
    Queue::assertPushed(RunImport::class);
    expect(ImportRun::query()->count())->toBe(1);

    $this->post(route('shopify-import.start'), ['steps' => ['products']])->assertSessionHasErrors('steps');
    expect(ImportRun::query()->count())->toBe(1);
    $this->post(route('shopify-import.start'), ['steps' => ['invoices']])->assertSessionHasErrors('steps.0');
});

test('a wrong token is explained when the import is started, before anything is queued', function () {
    Queue::fake();
    $store = actingAsOwner($this);
    app(AppInstaller::class)->enable($store, 'shopify-import');
    app(AppInstaller::class)->saveSettings($store, 'shopify-import', ['store_domain' => SHOP, 'access_token' => 'bad']);
    Http::fake([SHOP.'/*' => Http::response([], 401)]);

    $this->post(route('shopify-import.start'), ['steps' => ['products']])->assertSessionHasErrors('steps');

    Queue::assertNothingPushed();
    expect(ImportRun::query()->count())->toBe(0);
});

test('the mapper keeps what a product needs: options, pictures beyond the variants, and tags', function () {
    $rows = Mapper::productRows(shopifyProducts()[0], ['Kurtas']);

    expect($rows)->toHaveCount(3)->and($rows[0]['title'])->toBe('Block-print Kurta')->and($rows[0]['categories'])->toBe('Kurtas')->and($rows[0]['option1name'])->toBe('Size')
        ->and($rows[1]['option1value'])->toBe('M')->and($rows[2])->toBe(['handle' => 'block-print-kurta', 'imagesrc' => 'https://cdn.shopify.com/c.jpg', 'imageposition' => '3', 'imagealttext' => '']);
});
