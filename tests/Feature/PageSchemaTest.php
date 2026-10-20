<?php

use App\Models\Category;
use App\Models\Page;
use App\Storefront\BlockCatalog;
use App\Storefront\LinkResolver;
use App\Storefront\PageSchema;
use App\Storefront\ThemeTokens;
use Illuminate\Validation\ValidationException;

function section(array $overrides = []): array
{
    return array_merge(['id' => 's1', 'type' => 'hero', 'variant' => 'split', 'props' => ['heading' => 'Hi']], $overrides);
}

function schema(array ...$sections): array
{
    return ['schemaVersion' => 1, 'sections' => $sections];
}

test('a valid page is accepted and normalised', function () {
    $clean = PageSchema::normalise(schema(section(['style' => ['background' => 'dark', 'align' => 'center', 'rogue' => 'x', 'spacing' => 'huge']])));

    expect($clean['sections'][0])->toMatchArray([
        'id' => 's1', 'type' => 'hero', 'variant' => 'split',
        'style' => ['background' => 'dark', 'align' => 'center'],
        'visibility' => ['mobile' => true, 'desktop' => true],
    ]);
});

test('invalid pages are rejected', function (array $input) {
    expect(fn () => PageSchema::normalise($input))->toThrow(ValidationException::class);
})->with([
    'wrong version' => [['schemaVersion' => 2, 'sections' => []]],
    'sections not a list' => [['schemaVersion' => 1, 'sections' => ['a' => []]]],
    'unknown type' => [schema(section(['type' => 'script']))],
    'a region as a page section' => [schema(section(['type' => 'header', 'variant' => 'left']))],
    'unknown variant' => [schema(section(['variant' => 'spinning']))],
    'bad id' => [schema(section(['id' => 'a b<script>']))],
    'duplicate ids' => [schema(section(), section())],
    'props not an object' => [schema(section(['props' => 'text']))],
    'oversized section' => [schema(section(['props' => ['x' => str_repeat('a', 50000)]]))],
]);

test('a page cannot exceed the section limit', function () {
    $sections = array_map(fn ($i) => section(['id' => "s$i"]), range(1, PageSchema::MAX_SECTIONS + 1));

    expect(fn () => PageSchema::normalise(['schemaVersion' => 1, 'sections' => $sections]))->toThrow(ValidationException::class);
});

test('regions only accept their own block type', function () {
    $header = PageSchema::region('header', ['id' => 'header', 'type' => 'header', 'variant' => 'centered', 'props' => []]);
    expect($header['variant'])->toBe('centered');

    expect(fn () => PageSchema::region('header', ['id' => 'h', 'type' => 'footer', 'variant' => 'simple']))->toThrow(ValidationException::class);
});

test('the php block catalog matches the react block folders', function () {
    $dir = resource_path('js/storefront/blocks');
    $found = [];

    foreach (glob("$dir/*/index.ts") as $file) {
        $source = file_get_contents($file);
        preg_match("/type: '([a-z_]+)'/", $source, $type);
        preg_match('/variants: \{(.*?)\n    \},/s', $source, $block);
        preg_match_all("/^\s{8}([a-z_]+): \{ label/m", $block[1] ?? '', $variants);
        $found[$type[1]] = $variants[1];
    }

    ksort($found);
    $expected = BlockCatalog::all();
    ksort($expected);

    expect($found)->toEqual($expected);
});

test('every block has at least three layout variants', function () {
    foreach (BlockCatalog::all() as $type => $variants) {
        expect(count($variants))->toBeGreaterThanOrEqual(3, "$type needs 3 variants");
    }
});

test('theme tokens fall back to defaults and reject invalid values', function () {
    $tokens = ThemeTokens::resolve(['brand' => '#112233', 'radius' => 'huge', 'surface' => 'red', 'evil' => 'x', 'button' => 'outline']);

    expect($tokens['brand'])->toBe('#112233')
        ->and($tokens['radius'])->toBe('md')
        ->and($tokens['surface'])->toBe('#ffffff')
        ->and($tokens['button'])->toBe('outline')
        ->and($tokens)->not->toHaveKey('evil');
});

test('links and media resolve from references and refuse unsafe targets', function () {
    $store = actingAsOwner($this);
    $category = Category::create(['title' => 'Sarees', 'slug' => 'sarees']);
    $product = makeProduct($store, ['slug' => 'red-saree']);
    Page::create(['store_id' => $store->id, 'slug' => 'about', 'title' => 'About'])->publish(PageSchema::empty());
    $resolver = app(LinkResolver::class);

    $out = $resolver->resolve([
        'a' => ['kind' => 'home'],
        'b' => ['kind' => 'category', 'id' => $category->id],
        'c' => ['kind' => 'product', 'id' => $product->id],
        'd' => ['kind' => 'page', 'slug' => 'about'],
        'e' => ['kind' => 'page', 'slug' => 'ghost'],
        'f' => ['kind' => 'url', 'value' => 'https://example.com/x'],
        'g' => ['kind' => 'url', 'value' => 'javascript:alert(1)'],
        'h' => ['kind' => 'phone', 'value' => '+91 98765 43210'],
        'i' => ['kind' => 'whatsapp', 'value' => '9876543210'],
        'j' => ['kind' => 'whatsapp', 'value' => '12345'],
        'k' => ['kind' => 'category', 'id' => 99999],
        'nested' => ['items' => [['link' => ['kind' => 'home']]]],
    ]);

    expect($out['a']['href'])->toBe('/')
        ->and($out['b']['href'])->toBe('/categories/sarees')
        ->and($out['c']['href'])->toBe('/products/red-saree')
        ->and($out['d']['href'])->toBe('/pages/about')
        ->and($out['e']['href'])->toBe('#')
        ->and($out['f']['href'])->toBe('https://example.com/x')
        ->and($out['g']['href'])->toBe('#')
        ->and($out['h']['href'])->toBe('tel:+919876543210')
        ->and($out['i']['href'])->toBe('https://wa.me/919876543210')
        ->and($out['j']['href'])->toBe('#')
        ->and($out['k']['href'])->toBe('#')
        ->and($out['nested']['items'][0]['link']['href'])->toBe('/');
});

test('a store can only reference its own uploaded media', function () {
    $store = actingAsOwner($this);
    $resolver = app(LinkResolver::class);

    $out = $resolver->resolve([
        'own' => ['path' => "stores/{$store->id}/products/a.jpg"],
        'other' => ['path' => 'stores/999999/products/a.jpg'],
        'sneaky' => ['path' => "stores/{$store->id}/../999/a.jpg"],
        'placeholder' => ['placeholder' => 'hero'],
    ]);

    expect($out['own']['url'])->toContain("stores/{$store->id}/products/a.jpg")
        ->and($out['other']['url'])->toBeNull()
        ->and($out['sneaky']['url'])->toBeNull()
        // Placeholders are never uploads: they show the theme's own photo.
        ->and($out['placeholder']['url'])->toStartWith('/demo-photos/')->toEndWith('/hero.webp');
});
