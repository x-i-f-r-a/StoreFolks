<?php

use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\User;
use App\Storefront\Demo\DemoData;
use App\Storefront\SectionDataLoader;
use App\Storefront\StarterContent;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

function editorStore(TestCase $test): Store
{
    $store = actingAsOwner($test, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme Threads', 'state' => 'Karnataka']));
    app(StorefrontProvisioner::class)->ensure($store);

    return $store;
}

function homeSchema(string $heading = 'New heading'): array
{
    $schema = StarterContent::home(Store::query()->first() ?? Store::factory()->make());
    $schema['sections'][0]['props']['heading'] = $heading;

    return $schema;
}

function draftPayload(Page $page, array $overrides = []): array
{
    $theme = StoreTheme::query()->first();

    return array_merge([
        'schema' => $page->draft ?? $page->publishedVersion->schema,
        'regions' => $theme->regions,
        'tokens' => $theme->tokens,
    ], $overrides);
}

test('the online store screen lists built in and custom pages', function () {
    editorStore($this);
    $this->post(route('online-store.pages.store'), ['title' => 'About us', 'template' => 'about']);

    $this->get(route('online-store.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('online-store/index')
        ->where('pages', fn ($pages) => collect($pages)->pluck('type')->unique()->sort()->values()->all() === ['account', 'cart', 'category', 'checkout', 'home', 'login', 'order_status', 'product'])
        ->where('pages.0.type', 'home')
        ->where('customPages.total', 1)
        ->where('customPages.data.0.title', 'About us'));
});

test('a stores built in pages are created on first visit for existing stores', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'legacy']));
    expect(Page::query()->count())->toBe(0);

    $this->get(route('online-store.index'))->assertOk();

    expect(Page::query()->pluck('type')->sort()->values()->all())->toBe(['account', 'cart', 'category', 'checkout', 'home', 'login', 'order_status', 'product']);
});

test('a new page starts as an unpublished draft from a template and goes live on publish', function () {
    editorStore($this);

    $response = $this->post(route('online-store.pages.store'), ['title' => 'Shipping policy', 'template' => 'shipping']);
    $page = Page::query()->where('type', 'page')->first();

    $response->assertRedirect(route('online-store.editor', $page));
    expect($page->slug)->toBe('shipping-policy')
        ->and($page->published_version_id)->toBeNull()
        ->and($page->draft['sections'][0]['type'])->toBe('rich_text')
        ->and($page->draft['sections'][0]['props']['body'])->toContain('not legal advice');

    $this->get('http://acme.shops.test/pages/shipping-policy')->assertNotFound();

    $this->postJson(route('online-store.publish', $page))->assertOk();
    $this->get('http://acme.shops.test/pages/shipping-policy')->assertOk()->assertInertia(fn ($p) => $p->where('page.sections.0.type', 'rich_text'));
});

test('page titles that collide with built in slugs are kept apart', function () {
    editorStore($this);
    $this->post(route('online-store.pages.store'), ['title' => 'Home', 'template' => 'blank']);
    $this->post(route('online-store.pages.store'), ['title' => 'System cart', 'template' => 'blank']);

    expect(Page::query()->where('type', 'page')->pluck('slug')->sort()->values()->all())->toBe(['home-2', 'system-cart-2-page']);
});

test('new page input is validated', function (array $input, string $field) {
    editorStore($this);

    $this->post(route('online-store.pages.store'), $input)->assertSessionHasErrors($field);
})->with([
    'no title' => [['title' => '', 'template' => 'blank'], 'title'],
    'bad template' => [['title' => 'Hello', 'template' => 'evil'], 'template'],
]);

test('the editor opens with the draft, shared regions, tokens and sample data', function () {
    $store = editorStore($this);
    makeProduct($store, ['title' => 'Sample Kurta']);
    $home = Page::query()->where('type', 'home')->first();

    $this->get(route('online-store.editor', $home))->assertOk()->assertInertia(fn ($p) => $p
        ->component('page-editor')
        ->where('page.type', 'home')
        ->where('document.sections.0.type', 'hero')
        ->where('document.regions.header.type', 'header')
        ->where('document.regions.footer.type', 'footer')
        ->has('document.tokens.brand')
        ->where('samples.product.title', 'Sample Kurta')
        ->has('samples.cart.lines')
        ->has('options.categories')
        ->where('options.system', fn ($s) => collect($s)->contains('key', 'cart'))
        ->where('hasUnpublished', false));
});

test('draft edits are saved privately and only publishing changes the live store', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $theme = StoreTheme::query()->first();
    $regions = $theme->regions;
    $regions['header']['props']['logoText'] = 'Draft Logo';

    $this->putJson(route('online-store.draft', $home), draftPayload($home, [
        'schema' => homeSchema('DRAFT HEADING'),
        'regions' => $regions,
        'tokens' => array_merge($theme->tokens, ['brand' => '#112233']),
    ]))->assertOk()->assertJson(['saved' => true, 'dirty' => true]);

    // Live store is untouched.
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p
        ->where('page.sections.0.props.heading', 'Acme Threads')
        ->where('regions.header.props.logoText', 'Acme Threads')
        ->where('tokens.brand', '#c9421d'));

    // The editor shows the draft.
    $this->get(route('online-store.editor', $home))->assertInertia(fn ($p) => $p
        ->where('document.sections.0.props.heading', 'DRAFT HEADING')
        ->where('document.regions.header.props.logoText', 'Draft Logo')
        ->where('document.tokens.brand', '#112233')
        ->where('hasUnpublished', true));

    $this->postJson(route('online-store.publish', $home))->assertOk();

    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p
        ->where('page.sections.0.props.heading', 'DRAFT HEADING')
        ->where('regions.header.props.logoText', 'Draft Logo')
        ->where('tokens.brand', '#112233'));
    expect(StoreTheme::query()->first()->draft_tokens)->toBeNull();
});

test('saving a draft rejects pages the storefront could not render', function (string $case) {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $schema = homeSchema();

    $schema['sections'] = match ($case) {
        'unknown block' => [[...$schema['sections'][0], 'type' => 'script']],
        'unknown layout' => [[...$schema['sections'][0], 'variant' => 'spin']],
        'a system block on the wrong page' => [['id' => 'x', 'type' => 'cart_view', 'variant' => 'page', 'props' => []]],
    };

    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => $schema]))->assertStatus(422)->assertJsonValidationErrors('schema');
})->with(['unknown block', 'unknown layout', 'a system block on the wrong page']);

test('essential sections cannot be removed from commerce pages', function () {
    editorStore($this);
    $product = Page::query()->where('type', 'product')->first();
    $schema = $product->draft;
    $schema['sections'] = array_values(array_filter($schema['sections'], fn ($s) => $s['type'] !== 'product_main'));

    $this->putJson(route('online-store.draft', $product), draftPayload($product, ['schema' => $schema]))->assertStatus(422);
    // Other sections can still be added around it.
    $schema = $product->draft;
    $schema['sections'][] = ['id' => 'faq1', 'type' => 'faq', 'variant' => 'list', 'props' => ['items' => []]];
    $this->putJson(route('online-store.draft', $product), draftPayload($product, ['schema' => $schema]))->assertOk();
});

test('editor scratch values and spoofed resolved fields are never stored', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $schema = $home->draft;
    $schema['sections'][0]['props']['__products'] = [['title' => 'junk']];
    $schema['sections'][0]['props']['cta'] = ['label' => 'Go', 'link' => ['kind' => 'url', 'value' => 'javascript:alert(1)', 'href' => 'javascript:alert(1)']];

    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => $schema]))->assertOk();
    $this->postJson(route('online-store.publish', $home));

    $stored = $home->refresh()->draft['sections'][0]['props'];
    expect($stored)->not->toHaveKey('__products');

    // The spoofed href is replaced by the server's own safe value when rendered.
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.props.cta.link.href', '#'));
});

test('invalid design tokens are dropped in favour of safe values', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $theme = StoreTheme::query()->first();

    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['tokens' => ['brand' => 'url(javascript:x)', 'radius' => 'lg']]))->assertOk();

    expect(StoreTheme::query()->first()->draft_tokens)->toMatchArray(['brand' => '#c9421d', 'radius' => 'lg']);
});

test('publishing records versions and a version can be restored into the draft', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();

    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => homeSchema('Version two')]));
    $this->postJson(route('online-store.publish', $home))->assertOk();

    $versions = $this->getJson(route('online-store.versions', $home))->assertOk()->json();
    expect($versions)->toHaveCount(2)->and($versions[0]['live'])->toBeTrue();

    $first = collect($versions)->firstWhere('live', false);
    $this->postJson(route('online-store.restore', [$home, $first['id']]))->assertOk();

    // Restored into the draft only: the live store still shows version two.
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.props.heading', 'Version two'));
    $this->get(route('online-store.editor', $home))->assertInertia(fn ($p) => $p->where('document.sections.0.props.heading', 'Acme Threads')->where('hasUnpublished', true));
});

test('a version from another page cannot be restored', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $cart = Page::query()->where('type', 'cart')->first();

    $this->postJson(route('online-store.restore', [$home, $cart->published_version_id]))->assertNotFound();
});

test('only custom pages can be deleted', function () {
    editorStore($this);
    $this->post(route('online-store.pages.store'), ['title' => 'Temp', 'template' => 'blank']);
    $custom = Page::query()->where('type', 'page')->first();
    $home = Page::query()->where('type', 'home')->first();

    $this->delete(route('online-store.pages.destroy', $home))->assertForbidden();
    $this->delete(route('online-store.pages.destroy', $custom))->assertRedirect();

    expect(Page::query()->whereKey($custom->id)->exists())->toBeFalse()->and(Page::query()->whereKey($home->id)->exists())->toBeTrue();
});

test('another stores pages cannot be opened or changed', function () {
    $other = Store::factory()->create(['slug' => 'beta']);
    app(StorefrontProvisioner::class)->ensure($other);
    $theirs = Page::withoutGlobalScopes()->where('store_id', $other->id)->where('type', 'home')->first();

    editorStore($this);

    $this->get(route('online-store.editor', $theirs))->assertNotFound();
    $this->putJson(route('online-store.draft', $theirs), ['schema' => homeSchema()])->assertNotFound();
    $this->postJson(route('online-store.publish', $theirs))->assertNotFound();
    $this->getJson(route('online-store.versions', $theirs))->assertNotFound();
});

test('images can be uploaded to the library and are listed for this store only', function () {
    Storage::fake('public');
    $store = editorStore($this);

    $upload = $this->postJson(route('online-store.media.store'), ['file' => UploadedFile::fake()->create('banner.jpg', 100, 'image/jpeg')])->assertCreated();
    $path = $upload->json('path');

    expect($path)->toStartWith("stores/{$store->id}/media/");
    Storage::disk('public')->assertExists($path);

    $this->getJson(route('online-store.media'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'banner.jpg')->assertJsonPath('lastPage', 1);

    $this->postJson(route('online-store.media.store'), ['file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertStatus(422);
    $this->postJson(route('online-store.media.store'), [])->assertStatus(422);

    // The saved reference resolves to a real URL on the storefront, for this store only.
    $home = Page::query()->where('type', 'home')->first();
    $schema = $home->draft;
    $schema['sections'][0]['props']['image'] = ['path' => $path, 'alt' => 'Banner'];
    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => $schema]));
    $this->postJson(route('online-store.publish', $home));
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.props.image.url', fn ($url) => str_contains($url, $path)));
});

test('product previews follow the sections current settings', function () {
    $store = editorStore($this);
    makeProduct($store, ['title' => 'A']);
    makeProduct($store, ['title' => 'B']);

    $this->postJson(route('online-store.preview-products'), ['source' => 'newest', 'limit' => 1])->assertOk()->assertJsonCount(1);
    $this->postJson(route('online-store.preview-products'), ['source' => 'newest', 'limit' => 10])->assertJsonCount(2);
    $this->postJson(route('online-store.preview-products'), ['source' => 'evil'])->assertStatus(422);
});

test('guests and users without a store cannot reach the editor', function () {
    $this->getJson(route('online-store.index'))->assertUnauthorized();

    $this->actingAs(User::factory()->create())->get(route('online-store.index'))->assertRedirect(route('onboarding.show'));
});

test('saving a draft that only fills in defaults does not count as an unpublished change', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $schema = $home->draft;

    // What the editor sends back after a round trip: empty strings dropped, defaults spelled out.
    foreach ($schema['sections'] as &$section) {
        $section['style'] = ['background' => $section['style']['background'] ?? 'surface', 'align' => 'left', 'spacing' => 'normal'];
        $section['props']['extra'] = null;
    }
    unset($section);

    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => $schema]))->assertOk()->assertJson(['dirty' => false]);
    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('pages.0.dirty', false));

    $schema['sections'][0]['props']['heading'] = 'A real change';
    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => $schema]))->assertJson(['dirty' => true]);
});

test('the editor lists every page for the page switcher', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();

    $this->get(route('online-store.editor', $home))->assertInertia(fn ($p) => $p
        ->has('switcher', 8)
        ->where('switcher.0.type', 'home')
        ->where('switcher.0.title', 'Home page'));
});

test('the canvas can preview a chosen product and category', function () {
    $store = editorStore($this);
    app(DemoData::class)->install($store, 'fashion');

    $product = Product::query()->where('title', 'Weekender Bag')->firstOrFail();
    $category = Category::query()->where('title', 'Bags')->firstOrFail();
    $productPage = Page::query()->where('type', 'product')->first();
    $categoryPage = Page::query()->where('type', 'category')->first();

    $this->get(route('online-store.editor', [$productPage, 'product' => $product->id]))->assertInertia(fn ($p) => $p
        ->where('samples.product.title', 'Weekender Bag')
        ->where('preview.product', $product->id));

    $this->get(route('online-store.editor', [$categoryPage, 'category' => $category->id]))->assertInertia(fn ($p) => $p
        ->where('samples.listing.title', 'Bags')
        ->where('samples.listing.total', 4)
        ->where('preview.category', $category->id));
});

test('the editor gets the theme photos for placeholder images', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();

    $this->get(route('online-store.editor', $home))->assertInertia(fn ($p) => $p
        ->where('placeholders.hero', fn ($url) => str_starts_with($url, '/demo-photos/') && str_ends_with($url, '/hero.webp'))
        ->where('placeholders.story', fn ($url) => str_ends_with($url, '/story.webp')));
});

test('the editor can preview what each catalogue section would show', function () {
    $store = editorStore($this);
    app(DemoData::class)->install($store, 'fashion');
    $product = Product::query()->where('title', 'Weekender Bag')->firstOrFail();

    $this->postJson(route('online-store.preview-section'), ['type' => 'product_grid', 'variant' => 'grid', 'props' => ['source' => 'newest', 'limit' => 3]])
        ->assertOk()->assertJsonCount(3, 'products');

    $this->postJson(route('online-store.preview-section'), ['type' => 'product_spotlight', 'props' => ['product_ids' => [$product->id]]])
        ->assertOk()->assertJsonPath('products.0.title', 'Weekender Bag')->assertJsonCount(1, 'products');

    $this->postJson(route('online-store.preview-section'), ['type' => 'collection_list', 'props' => ['source' => 'all', 'limit' => 5]])
        ->assertOk()->assertJsonCount(3, 'categories');

    $this->postJson(route('online-store.preview-section'), ['type' => 'product_grid', 'variant' => 'tabs', 'props' => ['tabs' => [['label' => 'Bags', 'category_id' => Category::query()->where('title', 'Bags')->value('id')]]]])
        ->assertOk()->assertJsonPath('tabs.0.label', 'Bags');

    $this->postJson(route('online-store.preview-section'), ['type' => 'hero'])->assertStatus(422);
});

test('a featured product section shows the picked product, or the newest when none is picked', function () {
    $store = editorStore($this);
    app(DemoData::class)->install($store, 'fashion');
    $picked = Product::query()->where('title', 'Canvas Tote Bag')->firstOrFail();

    $loader = app(SectionDataLoader::class);
    $data = $loader->load([
        ['id' => 'a', 'type' => 'product_spotlight', 'variant' => 'split', 'props' => ['product_ids' => [$picked->id]]],
        ['id' => 'b', 'type' => 'product_spotlight', 'variant' => 'split', 'props' => []],
    ]);

    expect($data['a']['products'][0]['id'])->toBe($picked->id)
        ->and($data['a']['products'][0]['excerpt'])->toContain('sample content')
        ->and($data['b']['products'])->toHaveCount(1);
});

test('your own pages and the image library are paged', function () {
    editorStore($this);

    foreach (range(1, 12) as $i) {
        $this->post(route('online-store.pages.store'), ['title' => "Page number $i", 'template' => 'blank']);
    }

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('customPages.total', 12)->where('customPages.last_page', 2)->has('customPages.data', 10));
    $this->get(route('online-store.index', ['page' => 2]))->assertInertia(fn ($p) => $p->has('customPages.data', 2));

    foreach (range(1, 26) as $i) {
        MediaFile::create(['path' => "stores/1/media/$i.jpg", 'name' => "$i.jpg", 'mime' => 'image/jpeg', 'size' => 100]);
    }

    $this->getJson(route('online-store.media'))->assertJsonCount(24, 'data')->assertJsonPath('lastPage', 2);
    $this->getJson(route('online-store.media', ['page' => 2]))->assertJsonCount(2, 'data');
});

test('a save from an older copy of the page is refused instead of overwriting newer work', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();

    $loaded = $this->get(route('online-store.editor', $home))->viewData('page')['props']['revision'];

    // Tab one saves; its revision moves on and it can keep saving.
    $next = $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => homeSchema('Tab one'), 'revision' => $loaded]))
        ->assertOk()->json('revision');
    expect($next)->not->toBe($loaded);
    $this->putJson(route('online-store.draft', $home), draftPayload($home->refresh(), ['schema' => homeSchema('Tab one again'), 'revision' => $next]))->assertOk();

    // Tab two still holds the copy it opened with: refused, and nothing it sent is stored.
    $this->putJson(route('online-store.draft', $home), draftPayload($home, ['schema' => homeSchema('Stale tab'), 'revision' => $loaded]))
        ->assertStatus(409)->assertJson(['conflict' => true]);
    $this->postJson(route('online-store.publish', $home), ['revision' => $loaded])->assertStatus(409);
    expect($home->refresh()->draft['sections'][0]['props']['heading'])->toBe('Tab one again');
});

test('applying a theme while the editor is open makes that editor reload before saving', function () {
    editorStore($this);
    $home = Page::query()->where('type', 'home')->first();
    $loaded = $this->get(route('online-store.editor', $home))->viewData('page')['props']['revision'];

    $this->post(route('online-store.theme'), ['slug' => 'voltage'])->assertRedirect();

    $this->putJson(route('online-store.draft', $home), draftPayload($home->refresh(), ['revision' => $loaded]))->assertStatus(409);
    expect(StoreTheme::query()->first()->theme_slug)->toBe('voltage');

    // A fresh load picks up the new theme and saves normally.
    $fresh = $this->get(route('online-store.editor', $home))->viewData('page')['props']['revision'];
    $this->putJson(route('online-store.draft', $home), draftPayload($home->refresh(), ['revision' => $fresh]))->assertOk();
});

test('creating a page from the dashboard sends the browser to the editor with a full page load', function () {
    editorStore($this);

    // The dashboard posts through Inertia; the editor is a separate bundle, so the answer must be a full redirect.
    $response = $this->post(route('online-store.pages.store'), ['title' => 'Our story', 'template' => 'about'], ['X-Inertia' => 'true']);

    $page = Page::query()->where('slug', 'our-story')->firstOrFail();
    $response->assertStatus(409)->assertHeader('X-Inertia-Location', route('online-store.editor', $page));
});
