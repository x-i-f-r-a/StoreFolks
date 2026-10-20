<?php

use App\Mail\Platform\PlatformNotice;
use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Publisher;
use App\Models\User;
use App\Packages\CustomBlocks;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Packages\ThemeSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

function devUser(string $status = 'active', string $slug = 'acme'): User
{
    $user = User::factory()->create();
    Publisher::query()->create(['user_id' => $user->id, 'slug' => $slug, 'name' => ucfirst($slug).' Studio', 'status' => $status, 'about' => 'We make things.']);

    return $user;
}

function platformAdmin(): User
{
    $admin = User::factory()->create(['email' => 'team@example.test']);
    config(['storefolks.admin_emails' => ['team@example.test']]);

    return $admin;
}

function devBlock(array $over = []): array
{
    return array_replace(json_decode(file_get_contents(app_path('Packages/Bundled/blocks/customer-quote.json')), true), ['id' => 'acme/quote-wall', 'name' => 'Quote wall'], $over);
}

test('anyone signed in can ask to become a developer, and the team is told', function () {
    Mail::fake();
    config(['storefolks.admin_emails' => ['team@example.test']]);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('developers.request'), ['name' => 'Acme Studio', 'slug' => 'acme', 'about' => 'Linen themes for small shops.', 'website' => 'https://acme.example'])->assertSessionHasNoErrors();

    $publisher = Publisher::query()->where('slug', 'acme')->firstOrFail();
    expect($publisher->status)->toBe('pending')->and($publisher->user_id)->toBe($user->id);
    Mail::assertQueued(PlatformNotice::class, fn ($m) => $m->hasTo('team@example.test'));

    // Pending developers cannot publish, and a second request is refused.
    $user->unsetRelation('publisher');
    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => json_encode(devBlock())])->assertSessionHasErrors('manifest');
    $this->actingAs($user)->post(route('developers.request'), ['name' => 'Again', 'slug' => 'again', 'about' => 'Trying twice please.'])->assertStatus(422);
});

test('developer short names must be free, well formed and not reserved', function (string $slug) {
    Publisher::query()->create(['slug' => 'taken', 'name' => 'Taken']);

    $this->actingAs(User::factory()->create())->post(route('developers.request'), ['name' => 'X Studio', 'slug' => $slug, 'about' => 'Something worthwhile.'])->assertSessionHasErrors('slug');
})->with(['taken', 'storefolks', 'Has Spaces', 'ab', '-bad-']);

test('a submission is checked at once and waits for review, nothing reaches merchants yet', function () {
    Mail::fake();
    config(['storefolks.admin_emails' => ['team@example.test']]);
    $user = devUser();

    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => json_encode(devBlock())])->assertSessionHasNoErrors();

    $version = PackageVersion::query()->firstWhere('status', 'in_review');
    expect($version)->not->toBeNull()->and($version->package->status)->toBe('in_review');
    Mail::assertQueued(PlatformNotice::class);

    $store = actingAsOwner($this);
    expect(CustomBlocks::installed($store->id))->not->toHaveKey('acme/quote-wall');
});

test('a bad submission lists every problem and stores nothing', function () {
    $user = devUser();
    $bad = devBlock(['category' => 'nope', 'description' => 'See https://evil.example', 'variants' => ['v' => ['label' => 'V', 'tree' => ['t' => 'script']]]]);

    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => json_encode($bad)])->assertSessionHasErrors('manifest');

    $errors = app('session.store')->get('errors')->getBag('default')->get('manifest');
    expect(count($errors))->toBeGreaterThanOrEqual(3);
    expect(Package::query()->where('slug', 'quote-wall')->exists())->toBeFalse();
});

test('not json and the wrong kind of package are refused', function () {
    $user = devUser();

    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => '{not json'])->assertSessionHasErrors('manifest');
    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => json_encode(['kind' => 'app', 'id' => 'acme-app', 'name' => 'App', 'version' => '1.0.0', 'entry' => 'App\\Apps\\Acme\\AcmeApp'])])->assertSessionHasErrors('manifest');
    $this->actingAs($user)->post(route('developers.submit'), ['manifest' => json_encode(devBlock(['id' => 'someone-else/block']))])->assertSessionHasErrors('manifest');
    expect(PackageVersion::query()->count())->toBe(PackageVersion::query()->whereHas('package.publisher', fn ($q) => $q->where('slug', 'storefolks'))->count());
});

test('a manifest can be uploaded as a file', function () {
    $user = devUser();

    $this->actingAs($user)->post(route('developers.submit'), ['file' => UploadedFile::fake()->createWithContent('block.json', json_encode(devBlock()))])->assertSessionHasNoErrors();

    expect(PackageVersion::query()->where('status', 'in_review')->count())->toBe(1);
});

test('the team approves a version and it goes live for every store', function () {
    Mail::fake();
    $dev = devUser();
    $version = app(PackageRegistry::class)->submit($dev->publisher, devBlock());
    $admin = platformAdmin();
    $store = actingAsOwner($this);

    $this->actingAs($admin)->get(route('platform.packages.index'))->assertInertia(fn ($p) => $p
        ->component('platform/packages')->where('queue.0.uid', 'acme/quote-wall')->where('queue.0.previous', null));

    $this->actingAs($admin)->post(route('platform.packages.approve', $version))->assertSessionHasNoErrors();

    expect($version->refresh()->status)->toBe('published')->and($version->package->refresh()->status)->toBe('published')->and($version->package->latest_version)->toBe('1.0.0');
    Mail::assertQueued(PlatformNotice::class, fn ($m) => $m->hasTo($dev->email) && str_contains($m->subjectText, 'is live'));

    // Available to add, not forced on anyone.
    expect(CustomBlocks::installed($store->id))->not->toHaveKey('acme/quote-wall');
    CustomBlocks::install($store, $version->package);
    expect(CustomBlocks::installed($store->id))->toHaveKey('acme/quote-wall');
});

test('a version sent back can be corrected and sent again under the same number', function () {
    Mail::fake();
    $dev = devUser();
    $version = app(PackageRegistry::class)->submit($dev->publisher, devBlock());
    $admin = platformAdmin();

    $this->actingAs($admin)->post(route('platform.packages.reject', $version), ['notes' => ''])->assertSessionHasErrors('notes');
    $this->actingAs($admin)->post(route('platform.packages.reject', $version), ['notes' => 'The heading is too long.'])->assertSessionHasNoErrors();
    expect($version->refresh()->status)->toBe('rejected')->and($version->review_notes)->toBe('The heading is too long.');
    Mail::assertQueued(PlatformNotice::class, fn ($m) => $m->hasTo($dev->email) && in_array('The heading is too long.', $m->lines, true));

    $fixed = devBlock(['description' => 'Fixed up.']);
    app(PackageRegistry::class)->submit($dev->publisher, $fixed);
    expect($version->refresh()->status)->toBe('in_review')->and($version->review_notes)->toBeNull()->and($version->manifest['description'])->toBe('Fixed up.');
});

test('a live version never changes, and a new version waits while the old one stays live', function () {
    $dev = devUser();
    $registry = app(PackageRegistry::class);
    $v1 = $registry->submit($dev->publisher, devBlock());
    $registry->approve($v1);

    expect(fn () => $registry->submit($dev->publisher, devBlock(['description' => 'Sneaky edit'])))->toThrow(InvalidPackage::class, 'already published');

    $v2 = $registry->submit($dev->publisher, devBlock(['version' => '1.1.0', 'description' => 'Better']));
    $package = $v1->package->refresh();

    // v1.1.0 is waiting, yet the package is still live at 1.0.0.
    expect($package->status)->toBe('published')->and($package->latest_version)->toBe('1.0.0')->and($v2->status)->toBe('in_review');

    $registry->approve($v2);
    expect($package->refresh()->latest_version)->toBe('1.1.0');
});

test('a developer can withdraw a version; stores keep it, no one new can add it', function () {
    $dev = devUser();
    $registry = app(PackageRegistry::class);
    $version = $registry->submit($dev->publisher, devBlock());
    $registry->approve($version);
    $store = actingAsOwner($this);
    CustomBlocks::install($store, $version->package);

    $this->actingAs($dev)->delete(route('developers.withdraw', $version))->assertSessionHasNoErrors();

    expect($version->refresh()->status)->toBe('withdrawn');
    // The store that added it keeps using the version it has.
    expect(CustomBlocks::installed($store->id))->toHaveKey('acme/quote-wall');

    // Someone else cannot withdraw it.
    $other = devUser('active', 'other');
    $this->actingAs($other)->delete(route('developers.withdraw', $version))->assertNotFound();
});

test('the review queue is for the platform team only', function () {
    $dev = devUser();
    $regular = User::factory()->create();
    platformAdmin();
    $version = app(PackageRegistry::class)->submit($dev->publisher, devBlock());

    foreach ([$dev, $regular] as $user) {
        $this->actingAs($user)->get(route('platform.packages.index'))->assertNotFound();
        $this->actingAs($user)->post(route('platform.packages.approve', $version))->assertNotFound();
        $this->actingAs($user)->patch(route('platform.packages.publisher', $dev->publisher), ['status' => 'suspended'])->assertNotFound();
    }

    expect($version->refresh()->status)->toBe('in_review');
});

test('approving a developer lets them publish, suspending hides everything they made at once', function () {
    Mail::fake();
    $dev = devUser('pending');
    $admin = platformAdmin();

    $this->actingAs($admin)->patch(route('platform.packages.publisher', $dev->publisher), ['status' => 'active'])->assertSessionHasNoErrors();
    expect($dev->publisher->refresh()->status)->toBe('active')->and($dev->publisher->approved_at)->not->toBeNull();
    Mail::assertQueued(PlatformNotice::class, fn ($m) => $m->hasTo($dev->email));

    $registry = app(PackageRegistry::class);
    $block = $registry->submit($dev->publisher, devBlock());
    $registry->approve($block);
    $theme = $registry->submit($dev->publisher, ['id' => 'acme/linen-co'] + ThemeSource::find('aurora')['home_template'] + ['kind' => 'theme', 'name' => 'Linen Co', 'version' => '1.0.0', 'category' => 'fashion', 'description' => 'Calm.', 'tokens' => ['brand' => '#2f5d50'], 'layout' => ThemeSource::find('aurora')['layout'], 'page_layouts' => ThemeSource::find('aurora')['page_layouts'], 'home_template' => ThemeSource::find('aurora')['home_template']]);
    $registry->approve($theme);
    expect(ThemeSource::find('acme/linen-co'))->not->toBeNull();

    $this->actingAs($admin)->patch(route('platform.packages.publisher', $dev->publisher), ['status' => 'suspended'])->assertSessionHasNoErrors();

    expect(ThemeSource::find('acme/linen-co'))->toBeNull();
    $store = actingAsOwner($this);
    CustomBlocks::install($store, $block->package);
    expect(CustomBlocks::installed($store->id))->not->toHaveKey('acme/quote-wall');

    // The platform's own publisher can never be touched from here.
    $this->actingAs($admin)->patch(route('platform.packages.publisher', Publisher::firstParty()), ['status' => 'suspended'])->assertNotFound();
});

test('the developer page and the docs are generated from the live rules', function () {
    $dev = devUser();

    $this->actingAs($dev)->get(route('developers.index'))->assertOk()->assertInertia(fn ($p) => $p->component('developers/index')->where('publisher.slug', 'acme')->where('isAdmin', false));

    $this->actingAs($dev)->get(route('developers.docs'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('developers/docs')
        ->where('pieces', fn ($pieces) => collect($pieces)->pluck('name')->contains('repeat') && collect($pieces)->pluck('name')->contains('button'))
        ->where('tokens', fn ($t) => collect($t)->pluck('name')->contains('brand'))
        ->has('examples.block.variants')
        ->has('layouts.header')
        ->where('limits.nodes', 150));
});

test('guests cannot reach the developer pages', function () {
    $this->get(route('developers.index'))->assertRedirect();
    $this->get(route('developers.docs'))->assertRedirect();
    $this->post(route('developers.submit'), [])->assertRedirect();
});
