<?php

use App\Mail\Store\OrderConfirmation;
use App\Models\Package;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\StorePackage;
use App\Packages\InvalidPackage;
use App\Packages\PackageRegistry;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppGate;
use App\Platform\Apps\AppInstaller;
use App\Platform\Apps\AppManifest;
use App\Platform\Apps\AppRegistry;
use App\Platform\Apps\Extensions;
use App\Platform\Apps\StoreEvent;
use App\Services\OrderService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Replace the discovered apps with a test set, so the platform is tested without depending on any real app. */
function fakeApps(array $apps): void
{
    $manifests = [];

    foreach ($apps as $app) {
        $manifests[$app['id']] = AppManifest::validate($app + ['entry' => 'App\\Apps\\Demo\\DemoApp', 'version' => '1.0.0', 'name' => ucfirst($app['id'])]);
        app(PackageRegistry::class)->publish(Publisher::firstParty(), $manifests[$app['id']], ['source' => 'bundled']);
    }

    $registry = new class(app(AppGate::class), app(Extensions::class), $manifests) extends AppRegistry
    {
        public function __construct(AppGate $gate, Extensions $extensions, private array $fake)
        {
            parent::__construct($gate, $extensions);
        }

        public function all(): array
        {
            return $this->fake;
        }
    };

    app()->instance(AppRegistry::class, $registry);
}

test('app manifests are validated', function (array $change, string $message) {
    try {
        AppManifest::validate($change + ['id' => 'good-app', 'name' => 'Good app', 'version' => '1.0.0', 'entry' => 'App\\Apps\\Good\\GoodApp']);
        $this->fail('Should have been refused.');
    } catch (InvalidPackage $e) {
        expect(implode(' ', $e->errors))->toContain($message);
    }
})->with([
    'bad id' => [['id' => 'Bad App'], 'id must be'],
    'bad version' => [['version' => 'one'], 'version must be'],
    'bad default' => [['default' => 'maybe'], 'default must be'],
    'entry outside apps folder' => [['entry' => 'App\\Models\\User'], 'entry must be a class inside'],
    'bad setting' => [['settings' => [['key' => 'Bad Key', 'label' => 'x']]], 'settings.0 needs a key'],
    'unknown setting type' => [['settings' => [['key' => 'k', 'label' => 'K', 'type' => 'script']]], 'unknown type'],
    'bad nav path' => [['admin' => ['nav' => [['title' => 'x', 'href' => 'javascript:x']]]], 'admin.nav.0'],
]);

test('every app that ships with the platform has a valid manifest and loads', function () {
    $apps = app(AppRegistry::class)->all();

    expect($apps)->toHaveKey('order-emails')
        ->and(Package::query()->where('kind', 'app')->where('slug', 'order-emails')->exists())->toBeTrue();

    foreach ($apps as $id => $manifest) {
        expect(class_exists($manifest['entry']))->toBeTrue("$id entry class is missing");
    }
});

test('default apps are on from the first request, with nothing to install', function () {
    $store = actingAsOwner($this);
    fakeApps([['id' => 'extra-on', 'default' => 'on'], ['id' => 'extra-off', 'default' => 'off'], ['id' => 'must-have', 'default' => 'locked']]);
    $gate = app(AppGate::class);

    expect($gate->enabled('extra-on', $store->id))->toBeTrue()
        ->and($gate->enabled('extra-off', $store->id))->toBeFalse()
        ->and($gate->enabled('must-have', $store->id))->toBeTrue()
        ->and($gate->enabled('unknown-app', $store->id))->toBeFalse()
        ->and(StorePackage::query()->count())->toBe(0);
});

test('a merchant can switch an app on or off, but not an essential one', function () {
    $store = actingAsOwner($this);
    fakeApps([['id' => 'extra-on', 'default' => 'on'], ['id' => 'extra-off', 'default' => 'off'], ['id' => 'must-have', 'default' => 'locked']]);
    $installer = app(AppInstaller::class);
    $gate = app(AppGate::class);

    $installer->disable($store, 'extra-on');
    $installer->enable($store, 'extra-off');
    expect($gate->enabled('extra-on', $store->id))->toBeFalse()
        ->and($gate->enabled('extra-off', $store->id))->toBeTrue();

    expect(fn () => $installer->disable($store, 'must-have'))->toThrow(ValidationException::class)
        ->and($gate->enabled('must-have', $store->id))->toBeTrue();

    $installer->enable($store, 'extra-on');
    expect($gate->enabled('extra-on', $store->id))->toBeTrue();
});

test('one store switching an app off does not affect another', function () {
    $mine = actingAsOwner($this);
    $other = Store::factory()->create();
    fakeApps([['id' => 'extra-on', 'default' => 'on']]);

    app(AppInstaller::class)->disable($mine, 'extra-on');

    expect(app(AppGate::class)->enabled('extra-on', $mine->id))->toBeFalse()
        ->and(app(AppGate::class)->enabled('extra-on', $other->id))->toBeTrue();
});

test('app listeners only run for stores where the app is on, and a crash stays contained', function () {
    $mine = actingAsOwner($this);
    $other = Store::factory()->create();
    fakeApps([['id' => 'extra-on', 'default' => 'on']]);

    $event = new class($mine->id) implements StoreEvent
    {
        public function __construct(public int $id) {}

        public function storeId(): int
        {
            return $this->id;
        }
    };

    $heard = [];
    $listener = new class($heard)
    {
        public function __construct(public array &$heard) {}

        public function handle($event): void
        {
            $this->heard[] = $event->id;

            if ($event->id === 999) {
                throw new RuntimeException('boom');
            }
        }
    };
    app()->instance('test.listener', $listener);

    (new AppContext(app(AppRegistry::class)->find('extra-on'), app(AppGate::class)))->listen($event::class, 'test.listener');

    Event::dispatch($event);
    expect($heard)->toBe([$mine->id]);

    app(AppInstaller::class)->disable($mine, 'extra-on');
    Event::dispatch($event);
    expect($heard)->toBe([$mine->id]);

    // A listener that throws is contained: dispatching does not fail.
    app(AppInstaller::class)->enable($other, 'extra-on');
    $crash = new class($other->id) extends stdClass implements StoreEvent
    {
        public function __construct(public int $id) {}

        public function storeId(): int
        {
            return $this->id;
        }
    };
    $crash->id = 999;
    expect(fn () => (new AppContext(app(AppRegistry::class)->find('extra-on'), app(AppGate::class)))->listen($crash::class, 'test.listener'))->not->toThrow(Throwable::class);
});

test('turning the order emails app off is refused because it is essential', function () {
    $store = actingAsOwner($this);

    $this->post(route('apps.toggle', 'order-emails'), ['enabled' => false])->assertSessionHasErrors('app');

    Mail::fake();
    app(OrderService::class)->create($store, [
        'items' => [['variant_id' => makeProduct($store, [], ['price' => 1000, 'inventory_quantity' => 3])->variants->first()->id, 'quantity' => 1]],
        'email' => 'buyer@example.com', 'payment_method' => 'cod', 'notify_customer' => true,
        'shipping_address' => ['name' => 'R', 'line1' => '1 Road', 'city' => 'Pune', 'state' => 'Karnataka', 'pincode' => '411001'],
    ], null, 'admin');
    Mail::assertQueued(OrderConfirmation::class);
});

test('the apps page lists apps and settings keep secrets encrypted and hidden', function () {
    $store = actingAsOwner($this);
    fakeApps([['id' => 'pay-demo', 'default' => 'on', 'settings' => [
        ['key' => 'key_id', 'label' => 'Key ID', 'type' => 'text'],
        ['key' => 'key_secret', 'label' => 'Key secret', 'type' => 'password'],
        ['key' => 'test_mode', 'label' => 'Test mode', 'type' => 'toggle'],
        ['key' => 'ignored', 'label' => 'x'],
    ]]]);

    $this->put(route('apps.settings', 'pay-demo'), ['settings' => ['key_id' => 'rzp_live_1', 'key_secret' => 'topsecret', 'test_mode' => true, 'not_declared' => 'x']])->assertSessionHasNoErrors();

    $raw = DB::table('store_packages')->where('store_id', $store->id)->value('settings');
    expect($raw)->not->toContain('topsecret')->and($raw)->not->toContain('rzp_live_1');
    expect(app(AppInstaller::class)->setting($store, 'pay-demo', 'key_secret'))->toBe('topsecret');

    // The page never sends the secret back, only that one is saved. Blank means keep.
    $this->get(route('apps.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->where('apps.0.values.key_id', 'rzp_live_1')
        ->where('apps.0.values.key_secret', '')
        ->where('apps.0.values.key_secret_saved', true)
        ->missing('apps.0.values.not_declared'));

    $this->put(route('apps.settings', 'pay-demo'), ['settings' => ['key_id' => 'rzp_live_2', 'key_secret' => '']]);
    expect(app(AppInstaller::class)->setting($store, 'pay-demo', 'key_secret'))->toBe('topsecret')
        ->and(app(AppInstaller::class)->setting($store, 'pay-demo', 'key_id'))->toBe('rzp_live_2');
});

test('core code never names a specific app', function () {
    // Apps may depend on the core; the core must not depend on any app. Folders under app/Apps are the apps.
    $apps = collect(glob(app_path('Apps/*'), GLOB_ONLYDIR))->map(fn ($d) => basename($d));
    expect($apps)->not->toBeEmpty();

    $core = collect(['Http', 'Models', 'Services', 'Storefront', 'Packages', 'Platform', 'Events', 'Mail', 'Listeners', 'Providers', 'Support', 'Domains'])
        ->flatMap(fn ($dir) => glob(app_path("$dir/{,*/,*/*/}*.php"), GLOB_BRACE) ?: []);

    foreach ($core as $file) {
        foreach ($apps as $app) {
            expect(file_get_contents($file))->not->toContain("App\\Apps\\$app", basename($file).' refers to the '.$app.' app');
        }
    }
});

test('the store page tells the browser which tab is open so switching tabs updates at once', function () {
    actingAsOwner($this);

    $this->get(route('apps.index'))->assertInertia(fn ($p) => $p->where('tab', 'apps'));
    $this->get(route('apps.index', ['tab' => 'themes']))->assertInertia(fn ($p) => $p->where('tab', 'themes'));
    $this->get(route('apps.index', ['tab' => 'blocks']))->assertInertia(fn ($p) => $p->where('tab', 'blocks'));
    $this->get(route('apps.index', ['tab' => 'nonsense']))->assertInertia(fn ($p) => $p->where('tab', 'apps'));
});
