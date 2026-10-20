<?php

use App\Models\Page;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\User;
use App\Storefront\BlockCatalog;
use App\Storefront\PageSchema;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeService;
use App\Storefront\ThemeTokens;
use Illuminate\Validation\ValidationException;

/** WCAG relative luminance contrast ratio between two #rrggbb colours. */
function contrast(string $a, string $b): float
{
    $lum = function (string $hex) {
        [$r, $g, $bl] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $f = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

        return 0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($bl);
    };

    [$hi, $lo] = [max($lum($a), $lum($b)), min($lum($a), $lum($b))];

    return ($hi + 0.05) / ($lo + 0.05);
}

test('there are exactly two free themes for every category', function () {
    $byCategory = collect(ThemeCatalog::all())->groupBy('category');

    expect(array_keys(ThemeCatalog::CATEGORIES))->toEqualCanonicalizing($byCategory->keys()->all())
        ->and(ThemeCatalog::all())->toHaveCount(16);

    foreach (ThemeCatalog::CATEGORIES as $key => $label) {
        expect($byCategory[$key])->toHaveCount(2, "$label needs two themes");
    }
});

test('every theme is valid: tokens, layouts and a home page the storefront accepts', function (string $slug) {
    $theme = ThemeCatalog::find($slug);
    $store = Store::factory()->make(['name' => 'Test Store']);

    // Tokens survive validation unchanged, so nothing was silently dropped.
    expect(ThemeTokens::resolve($theme['tokens']))->toBe($theme['tokens']);

    // Announcement, header and footer layouts exist.
    expect(BlockCatalog::hasVariant('announcement_bar', $theme['layout']['announcement']))->toBeTrue()
        ->and(BlockCatalog::hasVariant('header', $theme['layout']['header']))->toBeTrue()
        ->and(BlockCatalog::hasVariant('footer', $theme['layout']['footer']))->toBeTrue();

    // Every section the home page asks for survives normalisation (nothing silently dropped).
    $raw = ThemeCatalog::home($store, $theme);
    $home = PageSchema::normalise($raw, 'home');
    expect($home['sections'])->toHaveCount(count($raw['sections']))
        ->and(array_column($home['sections'], 'variant'))->toBe(array_column($raw['sections'], 'variant'));
})->with(array_keys(ThemeCatalog::all()));

test('themes are different designs, not recolours: no two share a home layout', function () {
    $store = Store::factory()->make(['name' => 'Test Store']);
    $layouts = collect(ThemeCatalog::all())->map(fn ($t) => collect(ThemeCatalog::home($store, $t)['sections'])->map(fn ($s) => $s['type'].':'.$s['variant'])->implode('|'));

    expect($layouts->unique())->toHaveCount($layouts->count());
});

test('every theme is readable: text, buttons and dark sections meet contrast guidelines', function (string $slug) {
    $t = ThemeCatalog::find($slug)['tokens'];

    expect(contrast($t['ink'], $t['surface']))->toBeGreaterThanOrEqual(7.0, "$slug body text")
        ->and(contrast($t['ink'], $t['subtle']))->toBeGreaterThanOrEqual(4.5, "$slug text on soft background")
        ->and(contrast($t['muted'], $t['surface']))->toBeGreaterThanOrEqual(4.5, "$slug secondary text")
        ->and(contrast($t['muted'], $t['subtle']))->toBeGreaterThanOrEqual(4.5, "$slug secondary text on soft background")
        ->and(contrast($t['brandContrast'], $t['brand']))->toBeGreaterThanOrEqual(4.5, "$slug button text")
        ->and(contrast($t['darkInk'], $t['dark']))->toBeGreaterThanOrEqual(7.0, "$slug text on dark sections");
})->with(array_keys(ThemeCatalog::all()));

test('onboarding answers map to a theme category and the right two themes', function () {
    expect(ThemeCatalog::categoryFor('fashion'))->toBe('fashion')
        ->and(ThemeCatalog::categoryFor('health'))->toBe('beauty')
        ->and(ThemeCatalog::categoryFor('auto'))->toBe('electronics')
        ->and(ThemeCatalog::categoryFor('kids'))->toBe('general')
        ->and(ThemeCatalog::categoryFor(null))->toBe('general')
        ->and(ThemeCatalog::categoryFor('nonsense'))->toBe('general')
        ->and(array_column(ThemeCatalog::forCategory('jewellery'), 'slug'))->toBe(['heirloom', 'solstice']);
});

test('a new store gets the recommended theme live from the start', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('onboarding.store'), [
        'selling_stage' => 'social', 'category' => 'jewellery', 'revenue_band' => 'under_50k', 'name' => 'Gold Co', 'slug' => 'gold-co',
    ])->assertRedirect(route('dashboard'));

    $this->get('http://gold-co.shops.test/')->assertOk()->assertInertia(fn ($p) => $p
        ->where('tokens.brand', '#946414')
        ->where('tokens.headingFont', 'cormorant-garamond')
        ->where('regions.header.variant', 'centered')
        ->where('page.sections.0.type', 'slideshow'));

    expect(StoreTheme::query()->first()->theme_slug)->toBe('heirloom');
});

test('applying a theme goes live at once on every page and keeps the merchants header links', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);
    $home = Page::query()->where('type', 'home')->first();

    $this->post(route('online-store.theme'), ['slug' => 'streetline'])->assertRedirect(route('online-store.index'));

    $theme = StoreTheme::query()->first();
    expect($theme->theme_slug)->toBe('streetline')
        ->and($theme->tokens['brand'])->toBe('#d02a1c')
        ->and($theme->draft_tokens)->toBeNull()
        ->and($theme->draft_regions)->toBeNull()
        ->and($theme->regions['header']['variant'])->toBe('minimal')
        ->and($theme->regions['header']['props']['logoText'])->toBe('Acme')
        ->and($theme->regions['header']['props']['links'])->toHaveCount(1);

    // The live store changes immediately, with no publish step, and the home page takes the theme's layout too.
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('tokens.brand', '#d02a1c')->where('regions.header.variant', 'minimal')->where('page.sections.0.variant', 'overlay'));
    expect($home->refresh()->publishedVersion->schema['sections'][0]['variant'])->toBe('overlay');
});

test('resetting the home page layout publishes the theme layout', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);
    $home = Page::query()->where('type', 'home')->first();

    $this->post(route('online-store.theme'), ['slug' => 'streetline', 'reset_home' => true]);

    expect($home->refresh()->publishedVersion->schema['sections'][0]['variant'])->toBe('overlay');
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('page.sections.0.variant', 'overlay'));
});

test('the online store page says when the home page is safe to reset', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);
    $home = Page::query()->where('type', 'home')->first();

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('homeUntouched', true));

    // A theme switch is generated content, still safe. A merchant publish is not.
    $this->post(route('online-store.theme'), ['slug' => 'streetline', 'reset_home' => true]);
    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('homeUntouched', true));

    $this->postJson(route('online-store.publish', $home))->assertOk();
    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('homeUntouched', false));
});

test('unknown themes are rejected', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);

    $this->post(route('online-store.theme'), ['slug' => 'evil'])->assertSessionHasErrors('slug');
    expect(fn () => app(ThemeService::class)->apply($store, 'evil'))->toThrow(ValidationException::class);
});

test('the online store screen offers every theme with the right ones first', function () {
    $store = actingAsOwner($this, Store::factory()->create(['category' => 'beauty']));
    app(StorefrontProvisioner::class)->ensure($store);

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p
        ->has('themes', 16)
        ->where('themes.0.recommended', true)
        ->where('themes.0.category', 'beauty')
        ->where('themes.1.category', 'beauty')
        ->where('themes.2.recommended', false));
});

test('every theme has a preview screenshot for the picker', function (string $slug) {
    expect(file_exists(public_path("theme-previews/$slug.jpg")))->toBeTrue("Missing public/theme-previews/$slug.jpg");
})->with(array_keys(ThemeCatalog::all()));

test('the theme picker gets each themes preview picture', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p->where('themes.0.preview', fn ($url) => str_starts_with($url, '/theme-previews/')));
});

test('every theme names valid layouts for the commerce pages', function (string $slug) {
    foreach (ThemeCatalog::pageLayouts($slug) as $block => $variant) {
        expect(BlockCatalog::hasVariant($block, $variant))->toBeTrue("$slug: $block has no layout '$variant'");
    }

    expect(array_keys(ThemeCatalog::pageLayouts($slug)))->toEqualCanonicalizing(array_keys(BlockCatalog::SYSTEM));
})->with(array_keys(ThemeCatalog::all()));

test('applying a theme restyles every commerce page in one step, and history keeps what was there', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);

    $variant = fn (string $type, string $block) => collect(Page::query()->where('type', $type)->first()->publishedVersion->schema['sections'])->firstWhere('type', $block)['variant'];

    $this->post(route('online-store.theme'), ['slug' => 'streetline'])->assertRedirect(route('online-store.index'));

    expect($variant('product', 'product_main'))->toBe('gallery_stack')
        ->and($variant('cart', 'cart_view'))->toBe('compact')
        ->and($variant('checkout', 'checkout_form'))->toBe('single')
        ->and($variant('account', 'account_area'))->toBe('cards')
        ->and($variant('login', 'customer_auth'))->toBe('centered');

    // Even a page the merchant published themselves is restyled; its old version stays in history.
    $cart = Page::query()->where('type', 'cart')->first();
    $this->postJson(route('online-store.publish', $cart))->assertOk();
    $before = $cart->versions()->count();
    $this->post(route('online-store.theme'), ['slug' => 'aurora']);

    expect($variant('cart', 'cart_view'))->toBe('page')
        ->and($variant('checkout', 'checkout_form'))->toBe('split')
        ->and($cart->versions()->count())->toBeGreaterThan($before);
});

test('a merchant can keep their home page while still restyling the rest', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);
    $home = Page::query()->where('type', 'home')->first();

    $this->post(route('online-store.theme'), ['slug' => 'streetline', 'reset_home' => false]);

    expect($home->refresh()->publishedVersion->schema['sections'][0]['variant'])->toBe('split');
    $this->get('http://acme.shops.test/')->assertInertia(fn ($p) => $p->where('tokens.brand', '#d02a1c'));
});

test('the theme picker explains what each theme will change', function () {
    $store = actingAsOwner($this, Store::factory()->create(['slug' => 'acme', 'name' => 'Acme']));
    app(StorefrontProvisioner::class)->ensure($store);

    $this->get(route('online-store.index'))->assertInertia(fn ($p) => $p
        ->has('themes.0.plan.look', 4)
        ->has('themes.0.plan.regions', 3)
        ->has('themes.0.plan.pages', 7)
        ->where('themes.0.plan.home', fn ($sections) => count($sections) >= 4));
});
