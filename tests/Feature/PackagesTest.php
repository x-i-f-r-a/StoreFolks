<?php

use App\Models\Package;
use App\Models\Page;
use App\Models\Publisher;
use App\Models\StorePackage;
use App\Models\StoreTheme;
use App\Packages\FirstPartyThemes;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Packages\ThemeManifest;
use App\Packages\ThemeSource;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeService;

function thirdPartyTheme(array $overrides = []): array
{
    $aurora = ThemeSource::find('aurora');

    return array_replace([
        'id' => 'acme/linen-co',
        'kind' => 'theme',
        'name' => 'Linen & Co',
        'version' => '1.0.0',
        'category' => 'fashion',
        'description' => 'A calm linen look.',
        'tokens' => ['brand' => '#2f5d50', 'brandContrast' => '#ffffff', 'headingFont' => 'lora', 'bodyFont' => 'inter'],
        'layout' => $aurora['layout'],
        'page_layouts' => $aurora['page_layouts'],
        'home_template' => $aurora['home_template'],
    ], $overrides);
}

function acme(): Publisher
{
    return Publisher::query()->create(['slug' => 'acme', 'name' => 'Acme Studio']);
}

test('the platform themes are published as packages and match the catalogue', function () {
    $themes = ThemeSource::all();

    expect($themes)->toHaveCount(16)
        ->and(array_keys($themes))->toEqualCanonicalizing(array_keys(ThemeCatalog::all()))
        ->and($themes['aurora']['tokens'])->toBe(ThemeCatalog::find('aurora')['tokens'])
        ->and($themes['aurora']['page_layouts'])->toBe(ThemeCatalog::pageLayouts('aurora'));

    // Every theme's home page is stored as data with the store name left as a placeholder.
    expect(json_encode($themes['aurora']['home_template']))->toContain(ThemeManifest::PLACEHOLDER);
});

test('syncing the platform themes again changes nothing', function () {
    $before = Package::query()->count();

    expect(app(FirstPartyThemes::class)->sync())->toBe([])
        ->and(Package::query()->count())->toBe($before);
});

test('a changed platform theme gets a new patch version and the old one is kept', function () {
    $package = Package::query()->where('slug', 'aurora')->firstOrFail();
    $manifest = $package->latest()->manifest;
    $manifest['tokens']['brand'] = '#222222';
    $manifest['version'] = '1.0.1';

    app(PackageRegistry::class)->publish(Publisher::firstParty(), $manifest, ['source' => 'bundled']);

    expect($package->refresh()->latest_version)->toBe('1.0.1')
        ->and($package->versions()->count())->toBe(2)
        ->and(ThemeSource::find('aurora')['tokens']['brand'])->toBe('#222222');
});

test('a published version can never be changed', function () {
    $manifest = Package::query()->where('slug', 'aurora')->firstOrFail()->latest()->manifest;
    $manifest['tokens']['brand'] = '#222222';

    expect(fn () => app(PackageRegistry::class)->publish(Publisher::firstParty(), $manifest))
        ->toThrow(InvalidPackage::class, 'already published with different contents');
});

test('a data theme from another developer validates, publishes and appears for merchants', function () {
    app(PackageRegistry::class)->publish(acme(), thirdPartyTheme());

    $theme = ThemeSource::find('acme/linen-co');

    expect($theme['name'])->toBe('Linen & Co')
        ->and($theme['publisher'])->toBe('Acme Studio')
        // Anything the theme left out falls back to the defaults, so it always renders.
        ->and($theme['tokens']['brand'])->toBe('#2f5d50')
        ->and($theme['tokens']['surface'])->toBe('#ffffff');

    // Developers cannot sneak into the platform's own short names.
    expect(ThemeSource::find('linen-co'))->toBeNull();
});

test('applying a package theme restyles the store and fills in its name', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $store->update(['name' => 'Jaipur Linen']);
    app(PackageRegistry::class)->publish(acme(), thirdPartyTheme());

    app(ThemeService::class)->apply($store, 'acme/linen-co', resetHome: true, live: true);

    expect(StoreTheme::query()->first()->tokens['brand'])->toBe('#2f5d50')
        ->and(json_encode(Page::query()->where('type', 'home')->first()->publishedVersion->schema))->toContain('Jaipur Linen')
        ->not->toContain('{{store.name}}');

    $install = StorePackage::query()->with('package')->first();
    expect($install->package->slug)->toBe('linen-co')->and($install->status)->toBe('on');

    // Switching theme keeps one active theme on record.
    app(ThemeService::class)->apply($store, 'simple', resetHome: false, live: true);
    expect(StorePackage::query()->where('status', 'on')->count())->toBe(1)
        ->and(StorePackage::query()->count())->toBe(2);
});

test('a suspended developer disappears from the store', function () {
    $publisher = acme();
    app(PackageRegistry::class)->publish($publisher, thirdPartyTheme());
    expect(ThemeSource::find('acme/linen-co'))->not->toBeNull();

    $publisher->update(['status' => 'suspended']);
    app(PackageRegistry::class)->flush();

    expect(ThemeSource::find('acme/linen-co'))->toBeNull();
});

test('bad themes are refused with every problem listed', function (array $change, string $message) {
    try {
        app(PackageRegistry::class)->publish(acme(), thirdPartyTheme($change));
        $this->fail('The theme should have been refused.');
    } catch (InvalidPackage $e) {
        expect(implode(' ', $e->errors))->toContain($message);
    }
})->with([
    'unknown token' => [['tokens' => ['brand' => '#2f5d50', 'sparkle' => 'yes']], 'tokens.sparkle is not a known token'],
    'bad colour' => [['tokens' => ['brand' => 'red']], 'tokens.brand has an invalid value'],
    'font not on the list' => [['tokens' => ['headingFont' => 'comic-papyrus']], 'fonts must come from the font list'],
    'unknown header layout' => [['layout' => ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'holographic', 'footer' => 'simple']], 'layout.header must be an existing header layout'],
    'unknown commerce page' => [['page_layouts' => ['nonsense' => 'x']], 'page_layouts.nonsense is not a commerce page block'],
    'wrong publisher' => [['id' => 'someone-else/linen'], 'must start with "acme/"'],
    'script in the data' => [['description' => '<script>alert(1)</script>'], 'looks like code'],
    'javascript link' => [['home_template' => ['schemaVersion' => 1, 'sections' => [['id' => 'h1', 'type' => 'hero', 'variant' => 'overlay', 'props' => ['heading' => 'x', 'cta' => ['kind' => 'url', 'value' => 'javascript:alert(1)']]]]]], 'looks like code'],
    'unknown placeholder' => [['home_template' => ['schemaVersion' => 1, 'sections' => [['id' => 'h1', 'type' => 'hero', 'variant' => 'overlay', 'props' => ['heading' => '{{user.password}}']]]]], 'unknown placeholder'],
    'unknown block' => [['home_template' => ['schemaVersion' => 1, 'sections' => [['id' => 'h1', 'type' => 'evil_widget', 'variant' => 'x', 'props' => []]]]], 'home_template'],
    'bad version' => [['version' => 'latest'], 'version must be like 1.0.0'],
    'unknown kind' => [['kind' => 'plugin'], 'kind must be'],
]);
