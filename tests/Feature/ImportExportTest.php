<?php

use App\Jobs\DownloadProductImage;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Import;
use App\Models\Product;
use App\Models\Store;
use App\Services\Csv\CsvWriter;
use App\Services\OrderService;
use App\Support\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function csvFile(string $content, string $name = 'import.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

const SHOPIFY_PRODUCTS = <<<'CSV'
Handle,Title,Body (HTML),Vendor,Type,Tags,Published,Option1 Name,Option1 Value,Variant SKU,Variant Grams,Variant Inventory Tracker,Variant Inventory Qty,Variant Inventory Policy,Variant Price,Variant Compare At Price,Variant Requires Shipping,Image Src,Image Position,SEO Title,Status
linen-kurta,Linen Kurta,<p>Soft linen</p>,Kora,Kurta,"cotton, summer",TRUE,Size,S,KUR-S,300,shopify,10,deny,"1,299.00",1599.00,TRUE,http://93.184.216.34/a.jpg,1,Linen kurta | Kora,active
linen-kurta,,,,,,,,M,KUR-M,300,shopify,4,continue,1299.00,1599.00,TRUE,http://93.184.216.34/b.jpg,2,,
plain-mug,Plain Mug,,,,,FALSE,Title,Default Title,MUG-1,,shopify,50,deny,249,,TRUE,,,,
CSV;

test('a shopify product csv imports products, variants, options and stock', function () {
    Queue::fake();
    actingAsOwner($this);

    $this->post(route('import.store', 'products'), ['file' => csvFile(SHOPIFY_PRODUCTS)])->assertSessionHasNoErrors();

    $kurta = Product::query()->where('slug', 'linen-kurta')->with('variants')->first();

    expect($kurta->title)->toBe('Linen Kurta')
        ->and($kurta->status)->toBe('active')
        ->and($kurta->tags)->toBe(['cotton', 'summer'])
        ->and($kurta->options)->toBe([['name' => 'Size', 'values' => ['S', 'M']]])
        ->and($kurta->variants)->toHaveCount(2)
        ->and($kurta->variants[0]->price)->toBe(129900)
        ->and($kurta->variants[0]->compare_at_price)->toBe(159900)
        ->and($kurta->variants[0]->inventory_quantity)->toBe(10)
        ->and($kurta->variants[1]->allow_backorder)->toBeTrue()
        ->and($kurta->gst_rate)->toBe(18)
        ->and($kurta->seo_title)->toBe('Linen kurta | Kora');

    $mug = Product::query()->where('slug', 'plain-mug')->with('variants')->first();
    expect($mug->status)->toBe('draft')
        ->and($mug->options)->toBeNull()
        ->and($mug->variants[0]->title)->toBe('Default Title')
        ->and($mug->variants[0]->price)->toBe(24900);

    Queue::assertPushed(DownloadProductImage::class, 2);

    $record = Import::query()->first();
    expect($record->created_count)->toBe(2)->and($record->type)->toBe('products');
});

test('existing products are skipped unless update is on, and updates keep variant ids', function () {
    Queue::fake();
    actingAsOwner($this);

    $this->post(route('import.store', 'products'), ['file' => csvFile(SHOPIFY_PRODUCTS)]);
    $variantId = Product::query()->where('slug', 'linen-kurta')->first()->variants()->first()->id;

    $this->post(route('import.store', 'products'), ['file' => csvFile(SHOPIFY_PRODUCTS)]);
    expect(Import::query()->latest('id')->first()->skipped_count)->toBe(2)->and(Product::query()->count())->toBe(2);

    $changed = str_replace('"1,299.00"', '999.00', SHOPIFY_PRODUCTS);
    $this->post(route('import.store', 'products'), ['file' => csvFile($changed), 'update_existing' => true]);

    $variant = Product::query()->where('slug', 'linen-kurta')->first()->variants()->first();
    expect($variant->id)->toBe($variantId)->and($variant->price)->toBe(99900)->and(Product::query()->count())->toBe(2);
});

test('product import creates categories and handles bad rows without stopping', function () {
    Queue::fake();
    actingAsOwner($this);

    $csv = "Handle,Title,Variant Price,Categories,HSN Code,GST Rate\n"
        ."good-one,Good One,100,\"Women, Kurtas\",6204,12\n"
        .",,50,,,\n"
        ."another,Another,abc,,,\n";

    $this->post(route('import.store', 'products'), ['file' => csvFile($csv)])->assertSessionHasNoErrors();

    $good = Product::query()->where('slug', 'good-one')->first();
    expect($good->gst_rate)->toBe(12)->and($good->hsn_code)->toBe('6204')
        ->and(Category::query()->pluck('title')->sort()->values()->all())->toBe(['Kurtas', 'Women'])
        ->and($good->categories()->count())->toBe(2);

    // A handle-less row continues the previous product but, with no options, is ignored.
    // The unparseable price falls back to 0 with a warning.
    $record = Import::query()->first();
    expect($record->created_count)->toBe(2)->and($record->skipped_count)->toBe(0)
        ->and($record->errors)->toHaveCount(2)
        ->and(Product::query()->where('slug', 'good-one')->first()->variants()->count())->toBe(1);
});

test('our own product export imports back into another store', function () {
    Queue::fake();
    $a = actingAsOwner($this);
    $product = makeProduct($a, ['title' => 'Round Trip', 'slug' => 'round-trip', 'tags' => ['x', 'y'], 'hsn_code' => '6109'], ['price' => 55000, 'sku' => 'RT-1', 'inventory_quantity' => 7]);
    $category = Category::create(['title' => 'Basics', 'slug' => 'basics']);
    $product->categories()->attach($category->id);

    $csv = $this->get(route('export.download', 'products'))->assertOk()->streamedContent();
    expect($csv)->toContain('Round Trip')->toContain('550.00')->toContain('RT-1');

    $b = actingAsOwner($this, Store::factory()->create(['state' => 'Karnataka']));
    $this->post(route('import.store', 'products'), ['file' => csvFile($csv)]);

    $copy = Product::query()->where('slug', 'round-trip')->with(['variants', 'categories'])->first();
    expect($copy->store_id)->toBe($b->id)
        ->and($copy->variants[0]->price)->toBe(55000)
        ->and($copy->variants[0]->inventory_quantity)->toBe(7)
        ->and($copy->variants[0]->sku)->toBe('RT-1')
        ->and($copy->hsn_code)->toBe('6109')
        ->and($copy->tags)->toBe(['x', 'y'])
        ->and($copy->categories->pluck('title')->all())->toBe(['Basics']);
});

test('image urls are downloaded safely and blocked for private hosts', function () {
    Storage::fake('public');
    Http::fake(['93.184.216.34/*' => Http::response('fakeimagebytes', 200, ['Content-Type' => 'image/png'])]);
    $store = actingAsOwner($this);
    $product = makeProduct($store);

    (new DownloadProductImage($store->id, $product->id, 'http://93.184.216.34/p.png', 1, 'Front'))->handle();
    expect($product->images()->count())->toBe(1);
    Storage::disk('public')->assertExists($product->images()->first()->path);

    foreach (['http://127.0.0.1/x.png', 'http://192.168.1.5/x.png', 'http://169.254.169.254/latest', 'file:///etc/passwd'] as $url) {
        (new DownloadProductImage($store->id, $product->id, $url, 2))->handle();
    }
    expect($product->images()->count())->toBe(1);
    Http::assertSentCount(1);
});

test('customers import normalises phones and states and updates by email', function () {
    actingAsOwner($this);

    $csv = "First Name,Last Name,Email,Phone,Accepts Email Marketing,Address1,City,Province Code,Zip,Tags\n"
        ."Asha,Rao,ASHA@example.com,+91 98765 43210,yes,12 MG Road,Bengaluru,KA,560001,\"vip, repeat\"\n"
        ."Ravi,,ravi@example.com,12345,no,,,,,\n"
        .",,,,,,,,,\n";

    $this->post(route('import.store', 'customers'), ['file' => csvFile($csv)])->assertSessionHasNoErrors();

    $asha = Customer::query()->where('email', 'asha@example.com')->with('addresses')->first();
    expect($asha->phone)->toBe('9876543210')
        ->and($asha->accepts_marketing)->toBeTrue()
        ->and($asha->tags)->toBe(['vip', 'repeat'])
        ->and($asha->addresses[0]->state)->toBe('Karnataka')
        ->and(Customer::query()->where('email', 'ravi@example.com')->first()->phone)->toBeNull();

    $update = "First Name,Email,Phone\nAsha K,asha@example.com,9876543210\n";
    $this->post(route('import.store', 'customers'), ['file' => csvFile($update)]);
    expect(Customer::query()->count())->toBe(2)->and($asha->refresh()->first_name)->toBe('Asha K');
});

test('inventory import sets stock by sku and reports unknown skus', function () {
    $store = actingAsOwner($this);
    $variant = makeProduct($store, [], ['sku' => 'SKU-1', 'inventory_quantity' => 3])->variants[0];

    $this->post(route('import.store', 'inventory'), ['file' => csvFile("SKU,Quantity\nSKU-1,40\nNOPE,5\nSKU-1,abc\n")]);

    expect($variant->refresh()->inventory_quantity)->toBe(40);
    $record = Import::query()->first();
    expect($record->updated_count)->toBe(1)->and($record->skipped_count)->toBe(2);
    $this->assertDatabaseHas('inventory_adjustments', ['variant_id' => $variant->id, 'delta' => 37]);
});

test('import rejects bad files', function () {
    actingAsOwner($this);

    $this->post(route('import.store', 'products'), [])->assertSessionHasErrors('file');
    $this->post(route('import.store', 'products'), ['file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('file');
    $this->post(route('import.store', 'products'), ['file' => csvFile("Handle,Title\n")])->assertSessionHasErrors('file');
    $this->post(route('import.store', 'orders'), ['file' => csvFile("a\n1")])->assertNotFound();
});

test('every export downloads as csv and neutralises spreadsheet formulas', function (string $type) {
    $store = actingAsOwner($this);
    makeProduct($store, ['title' => '=HYPERLINK("http://evil.test")']);

    $response = $this->get(route('export.download', $type))->assertOk();

    expect($response->headers->get('content-type'))->toContain('text/csv');

    if ($type === 'products') {
        expect($response->streamedContent())->toContain("'=HYPERLINK")->not->toContain(',=HYPERLINK');
    }
})->with(['products', 'customers', 'orders', 'inventory', 'discounts']);

test('exports only contain the current stores data', function () {
    $mine = actingAsOwner($this);
    makeProduct($mine, ['title' => 'Mine']);
    makeProduct(Store::factory()->create(), ['title' => 'Theirs']);
    app(CurrentStore::class)->set($mine);

    $csv = $this->get(route('export.download', 'products'))->streamedContent();
    expect($csv)->toContain('Mine')->not->toContain('Theirs');
    $this->get(route('export.download', 'secrets'))->assertNotFound();
});

test('orders export has one row per line item with rupee amounts', function () {
    $store = actingAsOwner($this);
    $product = makeProduct($store, ['gst_rate' => 0], ['price' => 150000]);
    app(OrderService::class)->create($store, [
        'items' => [['variant_id' => $product->variants[0]->id, 'quantity' => 2]],
        'payment_method' => 'cod',
        'shipping_address' => ['name' => 'Asha', 'line1' => '1 MG Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ]);

    $lines = array_filter(explode("\n", $this->get(route('export.download', 'orders'))->streamedContent()));
    expect($lines)->toHaveCount(2)
        ->and($lines[1] ?? $lines[array_key_last($lines)])->toContain('#1001')->toContain('3000.00')->toContain('1500.00');
});

test('csv writer helpers', function () {
    expect(CsvWriter::money(12050))->toBe('120.50')->and(CsvWriter::money(null))->toBe('')
        ->and(CsvWriter::cell('=1+1'))->toBe("'=1+1")
        ->and(CsvWriter::cell('-5'))->toBe('-5')
        ->and(CsvWriter::cell(true))->toBe('TRUE');
});

test('the import export page and samples render', function () {
    actingAsOwner($this);

    $this->get(route('settings.import-export'))->assertOk()->assertInertia(fn ($p) => $p->component('settings/import-export'));
    foreach (['products', 'customers', 'inventory'] as $type) {
        $this->get(route('import.sample', $type))->assertOk();
    }
});

test('import history is paged', function () {
    $store = actingAsOwner($this);

    foreach (range(1, 12) as $i) {
        App\Models\Import::create(['user_id' => $store->owner_id, 'type' => 'products', 'filename' => "f$i.csv", 'created_count' => $i, 'updated_count' => 0, 'skipped_count' => 0]);
    }

    $this->get(route('settings.import-export'))->assertInertia(fn ($p) => $p->where('history.total', 12)->has('history.data', 10)->where('history.data.0.filename', 'f12.csv'));
    $this->get(route('settings.import-export', ['history_page' => 2]))->assertInertia(fn ($p) => $p->has('history.data', 2));
});
