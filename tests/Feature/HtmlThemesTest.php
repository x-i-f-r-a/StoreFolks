<?php

use App\Models\Publisher;
use App\Packages\BlockManifest;
use App\Packages\HtmlBlockCompiler;
use App\Packages\HtmlThemeBuilder;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Packages\ThemeManifest;
use App\Storefront\ThemeService;
use App\Support\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

const FRESHCERY = __DIR__.'/../../app/Packages/Bundled/html-themes/freshcery';

/** The theme's own release number, so a version bump in theme.json never breaks these tests. */
function freshceryVersion(): string
{
    return json_decode((string) file_get_contents(FRESHCERY.'/theme.json'), true)['version'];
}

/** @return array<string, mixed> */
function htmlBlock(array $tree, array $extra = []): array
{
    return array_replace([
        'id' => 'acme/hero', 'kind' => 'block', 'name' => 'Hero', 'version' => '1.0.0', 'category' => 'hero',
        'fields' => ['heading' => ['type' => 'text', 'label' => 'Heading'], 'image' => ['type' => 'image', 'label' => 'Image'], 'link' => ['type' => 'link', 'label' => 'Link']],
        'defaults' => ['heading' => 'Hi'],
        'variants' => ['v' => ['label' => 'V', 'tree' => $tree, 'css' => '.a{color:red}']],
    ], $extra);
}

test('the compiler turns designer html into the safe tree and drops what is not allowed', function () {
    $compiler = new HtmlBlockCompiler;
    $out = $compiler->compile('<section class="a b" style="color:red" onclick="x()"><script>alert(1)</script><h2>{{heading}}</h2><form><input></form><a href="https://evil.test" target="_blank">Out</a><img src="https://evil.test/x.png"><img src="assets/img/a.jpg" data-sf-src="image"><div data-sf-each="products"><a href="#" data-sf-href="item.href">{{item.title}}</a></div></section>');
    $json = json_encode($out['tree']);

    expect($json)->not->toContain('script')->not->toContain('onclick')->not->toContain('evil.test')->not->toContain('form')
        ->and($json)->toContain('"tag":"section"')->toContain('sfi1')->toContain('"of":"products"')->toContain('{{item.href}}')->toContain('@asset\/img\/a.jpg')
        ->and($out['css'])->toContain('.sfi1{color:red}')
        ->and($compiler->feeds)->toBe(['products'])
        ->and($compiler->assets)->toBe(['img/a.jpg']);

    BlockManifest::validate(htmlBlock($out['tree'], ['data' => ['products']]));
});

test('the manifest refuses html it cannot make safe', function (array $node, string $message) {
    expect(fn () => BlockManifest::validate(htmlBlock(['t' => 'el', 'tag' => 'div', 'children' => [$node]])))->toThrow(InvalidPackage::class, $message);
})->with([
    'a script tag' => [['t' => 'el', 'tag' => 'script'], 'tag that is not allowed'],
    'an inline handler' => [['t' => 'el', 'tag' => 'div', 'attrs' => ['onclick' => 'x()']], 'not allowed'],
    'inline style' => [['t' => 'el', 'tag' => 'div', 'attrs' => ['style' => 'color:red']], 'not allowed'],
    'a javascript link' => [['t' => 'el', 'tag' => 'a', 'attrs' => ['href' => 'javascript:alert(1)']], 'not allowed'],
    'an outside link' => [['t' => 'el', 'tag' => 'a', 'attrs' => ['href' => 'https://evil.test']], 'not allowed'],
    'a protocol relative link' => [['t' => 'el', 'tag' => 'a', 'attrs' => ['href' => '//evil.test']], 'not allowed'],
    'an outside picture' => [['t' => 'el', 'tag' => 'img', 'attrs' => ['src' => 'https://evil.test/a.png']], 'not allowed'],
    'a link bound to a text field' => [['t' => 'el', 'tag' => 'a', 'attrs' => ['href' => '{{heading}}']], 'not allowed'],
    'a picture bound to a link field' => [['t' => 'el', 'tag' => 'img', 'attrs' => ['src' => '{{link}}']], 'not allowed'],
    'children inside an img' => [['t' => 'el', 'tag' => 'img', 'attrs' => ['src' => '@asset/a.png'], 'children' => [['t' => 'txt', 'text' => 'x']]], 'cannot have anything'],
    'text that names a missing field' => [['t' => 'txt', 'text' => '{{nope}}'], 'not a text field'],
    'a feed that does not exist' => [['t' => 'repeat', 'of' => 'orders', 'children' => []], 'invalid value'],
]);

test('html layouts have their own larger ceilings, and ordinary ones keep the old ones', function () {
    $many = ['t' => 'el', 'tag' => 'div', 'children' => array_fill(0, 600, ['t' => 'el', 'tag' => 'span'])];
    BlockManifest::validate(htmlBlock($many));

    $tooMany = ['t' => 'el', 'tag' => 'div', 'children' => array_fill(0, 950, ['t' => 'el', 'tag' => 'span'])];
    expect(fn () => BlockManifest::validate(htmlBlock($tooMany)))->toThrow(InvalidPackage::class, 'at most');

    $plain = ['t' => 'stack', 'children' => array_fill(0, 160, ['t' => 'divider'])];
    expect(fn () => BlockManifest::validate(htmlBlock($plain)))->toThrow(InvalidPackage::class, 'at most');
});

test('the bundled freshcery theme builds and validates', function () {
    $builder = new HtmlThemeBuilder;
    $manifest = ThemeManifest::validate($builder->build(FRESHCERY));

    expect($manifest['blocks'])->toHaveCount(5)->and($manifest['css'])->not->toBeEmpty()->and($builder->assets)->toContain('img/bg-header.jpg');
    expect(array_map(fn ($b) => $b['data'] ?? [], $manifest['blocks']))->toContain(['products'], ['categories']);
});

test('a theme folder with scripts or stray files is reported, not used', function () {
    $dir = sys_get_temp_dir().'/sf-html-theme-'.uniqid();
    mkdir("$dir/assets", 0777, true);
    mkdir("$dir/blocks/hero", 0777, true);
    file_put_contents("$dir/theme.json", json_encode(['id' => 'acme/t', 'name' => 'T', 'category' => 'general', 'home' => ['hero']]));
    file_put_contents("$dir/blocks/hero/block.json", json_encode(['name' => 'Hero', 'category' => 'hero', 'fields' => ['h' => ['type' => 'text', 'label' => 'H']], 'defaults' => ['h' => 'Hi']]));
    file_put_contents("$dir/blocks/hero/block.html", '<div>{{h}}<script>x()</script></div>');
    file_put_contents("$dir/assets/run.js", 'alert(1)');
    file_put_contents("$dir/assets/bad.svg", '<svg><script>alert(1)</script></svg>');
    file_put_contents("$dir/assets/ok.png", 'png');

    $builder = new HtmlThemeBuilder;
    $manifest = $builder->build($dir);

    expect($builder->assets)->toBe(['ok.png'])->and(implode(' ', $builder->warnings))->toContain('run.js')->toContain('bad.svg')->toContain('Removed <script>');
    expect(json_encode($manifest))->not->toContain('"script"')->not->toContain('alert');
});

test('a published html theme serves its stylesheet fenced, its fonts from our address, and feeds the store data to its blocks', function () {
    Storage::fake('public');
    $builder = new HtmlThemeBuilder;
    $registry = app(PackageRegistry::class);
    $manifest = $builder->build(FRESHCERY);
    $builder->publishAssets(FRESHCERY, 'storefolks/freshcery', freshceryVersion());
    $registry->publish(Publisher::firstParty(), $manifest, ['source' => 'html']);

    $store = storeAt('acme');
    app(CurrentStore::class)->set($store);
    makeProduct($store, ['title' => 'Mango', 'slug' => 'mango']);
    app(ThemeService::class)->apply($store, 'freshcery', resetHome: true, live: true);

    $page = $this->get('http://acme.shops.test/')->assertOk();
    $href = $page->viewData('page')['props']['themeStyle']['href'];
    $scope = $page->viewData('page')['props']['themeStyle']['scope'];

    $page->assertInertia(fn ($p) => $p
        ->where('data.products4.products.0.title', 'Mango')
        ->where('blocks.storefolks/freshcery-products.variants.default.flush', true)
        ->where('blocks.storefolks/freshcery-hero.variants.default.scope', fn ($s) => str_starts_with($s, 'sfb-')));

    $css = $this->get('http://acme.shops.test'.$href)->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8')->getContent();

    expect($css)->toContain(".$scope ")->not->toContain('@asset/')->not->toContain('@import')->toContain('url(/theme-assets/storefolks/freshcery/'.freshceryVersion().'/fonts/font-awesome/webfonts/fa-solid-900.woff2)');

    $this->get('http://acme.shops.test/theme-assets/storefolks/freshcery/'.freshceryVersion().'/fonts/font-awesome/webfonts/fa-solid-900.woff2')->assertOk()->assertHeader('Content-Type', 'font/woff2');
    $this->get('http://acme.shops.test/theme-assets/storefolks/freshcery/'.freshceryVersion().'/img/bg-header.jpg')->assertNotFound();
    $this->get('http://acme.shops.test/theme-css/storefolks/freshcery/9.9.9.css')->assertNotFound();
});

/** A zip of the freshcery project under another publisher's name, plus any extra entries. */
function themeZip(array $extra = [], string $publisher = 'acme'): UploadedFile
{
    $path = sys_get_temp_dir().'/sf-test-'.uniqid().'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $theme = json_decode(file_get_contents(FRESHCERY.'/theme.json'), true);
    $theme['id'] = "$publisher/fresh";
    $zip->addFromString('fresh/theme.json', json_encode($theme));

    foreach (['blocks', 'assets/img', 'assets/css', 'assets/packages', 'assets/fonts'] as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(FRESHCERY.'/'.$folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && ! str_contains($file->getPathname(), 'webfonts')) {
                $zip->addFile($file->getPathname(), 'fresh/'.str_replace('\\', '/', substr($file->getPathname(), strlen(FRESHCERY) + 1)));
            }
        }
    }

    foreach ($extra as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();

    return new UploadedFile($path, 'theme.zip', 'application/zip', null, true);
}

test('a developer can send in a theme zip: it is built, checked, and waits for review with its files stored', function () {
    Storage::fake('public');
    $user = devUser();

    $this->actingAs($user)->post(route('developers.submit'), ['file' => themeZip()])->assertSessionHasNoErrors();

    $version = App\Models\PackageVersion::query()->where('status', 'in_review')->whereHas('package', fn ($q) => $q->where('kind', 'theme'))->firstOrFail();
    expect($version->status)->toBe('in_review')->and($version->manifest['id'])->toBe('acme/fresh')->and($version->manifest['blocks'])->toHaveCount(5);
    Storage::disk('public')->assertExists('package-assets/acme/fresh/'.freshceryVersion().'/img/bg-header.jpg');
});

test('a theme zip with scripts inside has them dropped and is otherwise accepted', function () {
    Storage::fake('public');

    $this->actingAs(devUser())->post(route('developers.submit'), ['file' => themeZip(['fresh/assets/js/app.js' => 'alert(1)'])])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing('package-assets/acme/fresh/'.freshceryVersion().'/js/app.js');
});

test('a theme zip for another publishers name is refused and stores nothing', function () {
    Storage::fake('public');

    $this->actingAs(devUser())->post(route('developers.submit'), ['file' => themeZip(publisher: 'someoneelse')])->assertSessionHasErrors('manifest');

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('opening a hostile zip is refused', function (string $name, string $content) {
    $path = sys_get_temp_dir().'/sf-bad-'.uniqid().'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('theme.json', '{}');
    $zip->addFromString($name, $content);
    $zip->close();

    $work = App\Packages\ThemeZip::workspace();

    expect(fn () => App\Packages\ThemeZip::extract($path, $work))->toThrow(InvalidPackage::class);
    App\Packages\ThemeZip::cleanup($work);
})->with([
    'a path that climbs out' => ['../evil.php', 'x'],
    'an absolute path' => ['/etc/evil', 'x'],
    'a windows drive path' => ['C:/evil.php', 'x'],
]);

test('a zip without a theme.json says so', function () {
    $path = sys_get_temp_dir().'/sf-empty-'.uniqid().'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('readme.txt', 'hi');
    $zip->close();
    $work = App\Packages\ThemeZip::workspace();

    expect(fn () => App\Packages\ThemeZip::extract($path, $work))->toThrow(InvalidPackage::class, 'theme.json was not found');
    App\Packages\ThemeZip::cleanup($work);
});

test('the bundled html themes sync once and are then left alone', function () {
    Storage::fake('public');

    expect(app(App\Packages\FirstPartyHtmlThemes::class)->sync())->toContain('storefolks/freshcery@'.freshceryVersion())
        ->and(app(App\Packages\FirstPartyHtmlThemes::class)->sync())->toBe([]);

    expect(App\Packages\ThemeSource::find('freshcery')['css'])->toBeTrue();
});

test('a developer can delete an unused theme with its blocks and files, but not one a store uses', function () {
    Storage::fake('public');
    $user = devUser();
    $this->actingAs($user)->post(route('developers.submit'), ['file' => themeZip()])->assertSessionHasNoErrors();
    $theme = App\Models\Package::query()->where('kind', 'theme')->where('slug', 'fresh')->firstOrFail();

    // Someone else's package cannot be deleted.
    $this->actingAs(devUser(slug: 'other'))->delete(route('developers.destroy', $theme))->assertNotFound();

    $store = storeAt('acme');
    App\Models\StorePackage::query()->withoutGlobalScopes()->create(['store_id' => $store->id, 'package_id' => $theme->id, 'package_version_id' => $theme->versions()->first()->id, 'status' => 'on', 'installed_at' => now()]);
    $this->actingAs($user)->delete(route('developers.destroy', $theme))->assertRedirect();
    expect(App\Models\Package::query()->whereKey($theme->id)->exists())->toBeTrue();

    App\Models\StorePackage::query()->withoutGlobalScopes()->delete();
    $this->actingAs($user)->delete(route('developers.destroy', $theme))->assertRedirect();

    expect(App\Models\Package::query()->where('slug', 'like', 'fresh%')->count())->toBe(0);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('the developer page reports the upload limit and what the last upload did', function () {
    Storage::fake('public');
    $user = devUser();

    $this->actingAs($user)->get(route('developers.index'))->assertInertia(fn ($p) => $p->has('maxUploadMb')->where('import', null));

    $this->actingAs($user)->post(route('developers.submit'), ['file' => themeZip(['fresh/assets/js/app.js' => 'x'])]);
    $this->actingAs($user)->get(route('developers.index'))->assertInertia(fn ($p) => $p
        ->where('import.name', 'Freshcery')->where('import.blocks', 5)->where('import.zip', true)
        ->where('packages', fn ($packages) => collect($packages)->pluck('kind')->unique()->values()->all() === ['theme']));
});

test('a file the server refused to take says so, not nothing', function () {
    $user = devUser();
    $tooBig = new UploadedFile(sys_get_temp_dir().'/x.zip', 'x.zip', 'application/zip', UPLOAD_ERR_INI_SIZE, true);

    $this->actingAs($user)->post(route('developers.submit'), ['file' => $tooBig])->assertSessionHasErrors('file');
});
