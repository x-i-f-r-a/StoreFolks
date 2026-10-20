<?php

use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Page;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\User;
use App\Packages\BlockManifest;
use App\Packages\CustomBlocks;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Packages\ThemeSource;
use App\Storefront\BlockCatalog;
use App\Storefront\PageSchema;
use App\Storefront\StorefrontProvisioner;
use App\Storefront\ThemeService;
use Illuminate\Validation\ValidationException;

function blockManifest(array $overrides = []): array
{
    return array_replace([
        'id' => 'acme/promo-strip',
        'kind' => 'block',
        'name' => 'Promo strip',
        'version' => '1.0.0',
        'category' => 'content',
        'description' => 'A short promo line with a button.',
        'fields' => [
            'headline' => ['type' => 'text', 'label' => 'Headline'],
            'link' => ['type' => 'link', 'label' => 'Goes to'],
            'photo' => ['type' => 'image', 'label' => 'Picture'],
            'points' => ['type' => 'list', 'label' => 'Points', 'fields' => ['title' => ['type' => 'text', 'label' => 'Title'], 'pic' => ['type' => 'image', 'label' => 'Pic']]],
        ],
        'defaults' => ['headline' => 'Big news'],
        'variants' => [
            'plain' => ['label' => 'Plain', 'tree' => ['t' => 'stack', 'children' => [
                ['t' => 'heading', 'text' => '{{headline}}'],
                ['t' => 'button', 'label' => 'Go', 'link' => 'link', 'show' => 'headline'],
                ['t' => 'repeat', 'of' => 'points', 'children' => [['t' => 'text', 'text' => '{{item.title}}'], ['t' => 'image', 'src' => 'pic']]],
            ]]],
        ],
    ], $overrides);
}

function acmeStudio(): Publisher
{
    return Publisher::query()->firstOrCreate(['slug' => 'acme'], ['name' => 'Acme Studio']);
}

test('the blocks that ship with the platform are valid packages with three layouts each', function () {
    $blocks = Package::query()->where('kind', 'block')->get();

    expect($blocks->pluck('slug')->all())->toContain('feature-banner', 'customer-quote', 'simple-steps');

    foreach ($blocks as $package) {
        expect(count($package->latest()->manifest['variants']))->toBeGreaterThanOrEqual(3);
    }
});

test('a block from another developer validates and publishes', function () {
    $version = app(PackageRegistry::class)->publish(acmeStudio(), blockManifest());

    expect($version->manifest['id'])->toBe('acme/promo-strip')
        ->and($version->manifest['variants'])->toHaveKey('plain');
});

test('bad blocks are refused with every problem listed', function (array $change, string $message) {
    try {
        BlockManifest::validate(blockManifest($change));
        $this->fail('The block should have been refused.');
    } catch (InvalidPackage $e) {
        expect(implode(' ', $e->errors))->toContain($message);
    }
})->with([
    'unknown piece' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'script', 'src' => 'x']]]], 'piece that does not exist'],
    'unknown option' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'stack', 'onclick' => 'x', 'children' => []]]]], 'unknown option "onclick"'],
    'bad option value' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'stack', 'gap' => 'huge']]]], 'option "gap" has an invalid value'],
    'text refers to an unknown field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'text', 'text' => '{{nope}}']]]], 'not a text field'],
    'text refers to an image field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'text', 'text' => '{{photo}}']]]], 'not a text field'],
    'image bound to a text field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'image', 'src' => 'headline']]]], 'option "src" has an invalid value'],
    'button bound to an image field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'button', 'label' => 'x', 'link' => 'photo']]]], 'option "link" has an invalid value'],
    'show names a missing field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'divider', 'show' => 'ghost']]]], 'show must name one of the fields'],
    'item field used outside a repeat' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'text', 'text' => '{{item.title}}']]]], 'not a text field'],
    'repeat over a text field' => [['variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'repeat', 'of' => 'headline', 'children' => []]]]], 'option "of" has an invalid value'],
    'a web address anywhere' => [['description' => 'See https://evil.example'], 'web address'],
    'script in the data' => [['name' => '<script>x</script>'], 'looks like code'],
    'unknown field type' => [['fields' => ['x' => ['type' => 'html', 'label' => 'X']]], 'unknown type'],
    'nested lists' => [['fields' => ['a' => ['type' => 'list', 'label' => 'A', 'fields' => ['b' => ['type' => 'list', 'label' => 'B', 'fields' => ['c' => ['type' => 'text', 'label' => 'C']]]]]]], 'lists cannot be nested'],
    'default for an image' => [['defaults' => ['photo' => 'x.png']], 'images and links cannot have a default'],
    'default for a missing field' => [['defaults' => ['ghost' => 'x']], 'not one of the fields'],
    'wrong category' => [['category' => 'hacking'], 'category must be one of'],
    'no layouts' => [['variants' => []], 'between 1 and 8 layouts'],
]);

test('a layout cannot be nested too deep or be too large', function () {
    $deep = ['t' => 'divider'];

    foreach (range(1, 10) as $i) {
        $deep = ['t' => 'stack', 'children' => [$deep]];
    }

    expect(fn () => BlockManifest::validate(blockManifest(['variants' => ['v' => ['label' => 'V', 'tree' => $deep]]])))->toThrow(InvalidPackage::class, 'nested more than');

    $wide = ['t' => 'stack', 'children' => array_fill(0, 160, ['t' => 'divider'])];
    expect(fn () => BlockManifest::validate(blockManifest(['variants' => ['v' => ['label' => 'V', 'tree' => $wide]]])))->toThrow(InvalidPackage::class, 'at most');
});

test('platform blocks are available to every store and developer blocks only once added', function () {
    $store = actingAsOwner($this);
    app(PackageRegistry::class)->publish(acmeStudio(), blockManifest());

    expect(array_keys(CustomBlocks::installed()))->toContain('storefolks/feature-banner')->not->toContain('acme/promo-strip');

    $package = Package::query()->where('slug', 'promo-strip')->firstOrFail();
    CustomBlocks::install($store, $package);
    expect(array_keys(CustomBlocks::installed()))->toContain('acme/promo-strip');

    CustomBlocks::remove($store, $package);
    expect(array_keys(CustomBlocks::installed()))->not->toContain('acme/promo-strip');
});

test('a page can use an installed block and the storefront receives its definition', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);

    $schema = ['schemaVersion' => 1, 'sections' => [
        ['id' => 'q1', 'type' => 'storefolks/customer-quote', 'variant' => 'card', 'props' => ['quote' => 'Lovely cloth', 'author' => 'Meera']],
    ]];

    expect(PageSchema::normalise($schema, 'home')['sections'][0]['type'])->toBe('storefolks/customer-quote');

    // A block this store has not installed is refused, as is a layout the block does not have.
    $unknown = $schema;
    $unknown['sections'][0]['type'] = 'acme/not-installed';
    expect(fn () => PageSchema::normalise($unknown, 'home'))->toThrow(ValidationException::class);

    $badLayout = $schema;
    $badLayout['sections'][0]['variant'] = 'nope';
    expect(fn () => PageSchema::normalise($badLayout, 'home'))->toThrow(ValidationException::class);

    Page::query()->where('type', 'home')->first()->publish($schema, $store->owner_id, 'Test');

    $this->get('http://'.$store->slug.'.'.config('storefolks.store_domain').'/')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.sections.0.type', 'storefolks/customer-quote')
        ->has('blocks.storefolks/customer-quote.variants.card.tree')
        ->where('blocks.storefolks/customer-quote.fields.quote.type', 'textarea'));
});

test('a store only receives definitions of the blocks its page uses', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);

    $this->get('http://'.$store->slug.'.'.config('storefolks.store_domain').'/')->assertInertia(fn ($p) => $p->where('blocks', []));
});

test('the editor is given every block the store has installed', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $home = Page::query()->where('type', 'home')->first();

    $this->get(route('online-store.editor', $home))->assertInertia(fn ($p) => $p
        ->has('customBlocks.storefolks/feature-banner')
        ->has('customBlocks.storefolks/simple-steps')
        ->where('customBlocks.storefolks/simple-steps.fields.items.type', 'list'));
});

test('the store lists blocks and lets a merchant add and remove one', function () {
    $store = actingAsOwner($this);
    app(PackageRegistry::class)->publish(acmeStudio(), blockManifest());

    $this->get(route('apps.index'))->assertInertia(fn ($p) => $p->where('blocks', fn ($blocks) => collect($blocks)->pluck('id')->contains('acme/promo-strip')));

    $this->post(route('store.blocks.install', ['publisher' => 'acme', 'slug' => 'promo-strip']))->assertRedirect();
    expect(CustomBlocks::installed())->toHaveKey('acme/promo-strip');

    $this->delete(route('store.blocks.remove', ['publisher' => 'acme', 'slug' => 'promo-strip']))->assertRedirect();
    expect(CustomBlocks::installed())->not->toHaveKey('acme/promo-strip');
});

test('a block that pages still use cannot be removed', function () {
    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    app(PackageRegistry::class)->publish(acmeStudio(), blockManifest());
    CustomBlocks::install($store, Package::query()->where('slug', 'promo-strip')->firstOrFail());

    Page::query()->where('type', 'home')->first()->update(['draft' => ['schemaVersion' => 1, 'sections' => [
        ['id' => 'p1', 'type' => 'acme/promo-strip', 'variant' => 'plain', 'props' => ['headline' => 'Hi']],
    ]]]);

    $this->delete(route('store.blocks.remove', ['publisher' => 'acme', 'slug' => 'promo-strip']));

    expect(CustomBlocks::installed())->toHaveKey('acme/promo-strip');
});

test('another store never sees a block this store added', function () {
    $mine = actingAsOwner($this);
    $other = Store::factory()->create();
    app(PackageRegistry::class)->publish(acmeStudio(), blockManifest());
    CustomBlocks::install($mine, Package::query()->where('slug', 'promo-strip')->firstOrFail());

    expect(CustomBlocks::installed($mine->id))->toHaveKey('acme/promo-strip')
        ->and(CustomBlocks::installed($other->id))->not->toHaveKey('acme/promo-strip');
});

test('a suspended developer block stops being available', function () {
    $store = actingAsOwner($this);
    $publisher = acmeStudio();
    app(PackageRegistry::class)->publish($publisher, blockManifest());
    CustomBlocks::install($store, Package::query()->where('slug', 'promo-strip')->firstOrFail());
    expect(CustomBlocks::installed())->toHaveKey('acme/promo-strip');

    $publisher->update(['status' => 'suspended']);
    app(PackageRegistry::class)->flush();

    expect(CustomBlocks::installed())->not->toHaveKey('acme/promo-strip');
});

function themeWithBlock(array $over = []): array
{
    $aurora = ThemeSource::find('aurora');
    $block = blockManifest(['id' => 'acme/lookbook', 'name' => 'Lookbook']);

    return array_replace([
        'id' => 'acme/linen-co', 'kind' => 'theme', 'name' => 'Linen Co', 'version' => '1.0.0', 'category' => 'fashion', 'description' => 'Calm.',
        'tokens' => ['brand' => '#2f5d50'], 'layout' => $aurora['layout'], 'page_layouts' => $aurora['page_layouts'],
        'blocks' => [$block],
        'home_template' => ['schemaVersion' => 1, 'sections' => [
            ['id' => 'lb', 'type' => 'acme/lookbook', 'variant' => 'plain', 'props' => ['headline' => 'Welcome to {{store.name}}'], 'style' => [], 'visibility' => ['mobile' => true, 'desktop' => true]],
        ]],
    ], $over);
}

test('a theme can bring its own blocks and use them on its pages', function () {
    $dev = acmeStudio();
    $version = app(PackageRegistry::class)->publish($dev, themeWithBlock());

    expect($version->manifest['blocks'][0]['id'])->toBe('acme/lookbook')
        ->and(Package::query()->where(['kind' => 'block', 'slug' => 'lookbook'])->exists())->toBeTrue();

    $store = actingAsOwner($this);
    app(StorefrontProvisioner::class)->ensure($store);
    $store->update(['name' => 'Jaipur Linen']);
    expect(CustomBlocks::installed($store->id))->not->toHaveKey('acme/lookbook');

    // Applying the theme adds its blocks to the store, and the home page uses them.
    app(ThemeService::class)->apply($store, 'acme/linen-co', resetHome: true, live: true);

    expect(CustomBlocks::installed($store->id))->toHaveKey('acme/lookbook');
    $home = Page::query()->where('type', 'home')->first()->publishedVersion->schema;
    expect($home['sections'][0]['type'])->toBe('acme/lookbook')->and($home['sections'][0]['props']['headline'])->toBe('Welcome to Jaipur Linen');

    $this->get('http://'.$store->slug.'.'.config('storefolks.store_domain').'/')->assertInertia(fn ($p) => $p->has('blocks.acme/lookbook.variants.plain'));
});

test('the blocks inside a theme are reviewed, approved and sent back together with it', function () {
    $dev = User::factory()->create();
    $publisher = Publisher::query()->create(['user_id' => $dev->id, 'slug' => 'acme', 'name' => 'Acme', 'status' => 'active']);
    $registry = app(PackageRegistry::class);

    $theme = $registry->submit($publisher, themeWithBlock());
    $block = PackageVersion::query()->whereHas('package', fn ($q) => $q->where('slug', 'lookbook'))->firstOrFail();
    expect($block->status)->toBe('in_review');

    $registry->approve($theme);
    expect($block->refresh()->status)->toBe('published')->and($block->package->refresh()->status)->toBe('published');

    $second = $registry->submit($publisher, themeWithBlock(['version' => '1.1.0', 'blocks' => [blockManifest(['id' => 'acme/lookbook', 'name' => 'Lookbook', 'version' => '1.1.0'])]]));
    $registry->reject($second, 'Colours clash.');
    $newBlock = PackageVersion::query()->where('version', '1.1.0')->whereHas('package', fn ($q) => $q->where('slug', 'lookbook'))->firstOrFail();
    expect($newBlock->status)->toBe('rejected');
});

test('a theme can depend on blocks that are already published', function () {
    $registry = app(PackageRegistry::class);
    $theme = themeWithBlock(['blocks' => [], 'requires' => ['storefolks/feature-banner']]);
    $theme['home_template']['sections'][0] = ['id' => 'fb', 'type' => 'storefolks/feature-banner', 'variant' => 'centered', 'props' => ['heading' => 'Hi'], 'style' => [], 'visibility' => ['mobile' => true, 'desktop' => true]];

    $registry->publish(acmeStudio(), $theme);
    expect(ThemeSource::find('acme/linen-co')['block_ids'])->toBe(['storefolks/feature-banner']);

    $theme['requires'] = ['acme/does-not-exist'];
    $theme['version'] = '1.0.1';
    expect(fn () => $registry->publish(acmeStudio(), $theme))->toThrow(InvalidPackage::class, 'is not a published block');
});

test('themes cannot use blocks they did not bring or require, or sneak in other publishers blocks', function () {
    $registry = app(PackageRegistry::class);

    $unknown = themeWithBlock(['blocks' => []]);
    expect(fn () => $registry->publish(acmeStudio(), $unknown))->toThrow(InvalidPackage::class, 'unknown section type');

    $foreign = themeWithBlock(['blocks' => [blockManifest(['id' => 'someone-else/lookbook'])]]);
    expect(fn () => $registry->publish(acmeStudio(), $foreign))->toThrow(InvalidPackage::class, 'same publisher');

    $broken = themeWithBlock(['blocks' => [blockManifest(['id' => 'acme/lookbook', 'category' => 'nope'])]]);
    expect(fn () => $registry->publish(acmeStudio(), $broken))->toThrow(InvalidPackage::class, 'blocks.0: category must be one of');

    // The extra blocks only count while a theme is being checked.
    expect(BlockCatalog::allowedFor('home'))->not->toHaveKey('acme/lookbook');
});
