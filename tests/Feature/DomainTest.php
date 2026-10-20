<?php

use App\Domains\DnsResolver;
use App\Domains\DomainService;
use App\Models\Domain;
use App\Models\Store;
use Illuminate\Validation\ValidationException;

function fakeDns(array $map): void
{
    app()->instance(DnsResolver::class, new class($map) extends DnsResolver
    {
        public function __construct(private array $map) {}

        public function ips(string $hostname): array
        {
            return $this->map[$hostname] ?? [];
        }
    });
}

test('hostnames are validated when adding a domain', function (string $input, ?string $error) {
    $store = Store::factory()->create();

    if ($error === null) {
        expect(app(DomainService::class)->add($store, $input)->hostname)->toBe('www.shop.com');

        return;
    }

    expect(fn () => app(DomainService::class)->add($store, $input))->toThrow(ValidationException::class);
})->with([
    'plain host' => ['www.shop.com', null],
    'url pasted in' => ['https://WWW.Shop.com/path?x=1', null],
    'no tld' => ['localhost', 'invalid'],
    'ip address' => ['203.0.113.5', 'invalid'],
    'our store domain' => ['shops.test', 'reserved'],
    'a free subdomain' => ['evil.shops.test', 'reserved'],
    'the app host' => ['localhost', 'reserved'],
    'spaces' => ['my shop.com', 'invalid'],
]);

test('a domain can only be connected to one store', function () {
    $service = app(DomainService::class);
    $service->add(Store::factory()->create(), 'www.shop.com');

    expect(fn () => $service->add(Store::factory()->create(), 'WWW.SHOP.COM'))->toThrow(ValidationException::class);
});

test('a store has a domain limit', function () {
    $store = Store::factory()->create();
    $service = app(DomainService::class);

    foreach (range(1, config('storefolks.domains.max_per_store')) as $i) {
        $service->add($store, "site{$i}.com");
    }

    expect(fn () => $service->add($store, 'one-too-many.com'))->toThrow(ValidationException::class);
});

test('dns instructions use a cname for subdomains and an a record for bare domains', function () {
    $service = app(DomainService::class);

    expect($service->instructions('www.shop.com'))->toMatchArray(['type' => 'CNAME', 'name' => 'www', 'value' => 'stores.shops.test'])
        ->and($service->instructions('shop.com'))->toMatchArray(['type' => 'A', 'name' => '@', 'value' => '203.0.113.10'])
        ->and($service->instructions('shop.co.in'))->toMatchArray(['type' => 'A'])
        ->and($service->instructions('store.shop.co.in'))->toMatchArray(['type' => 'CNAME']);
});

test('verification activates a domain pointing at us and makes the first one primary', function () {
    fakeDns(['stores.shops.test' => ['198.51.100.7'], 'www.shop.com' => ['198.51.100.7']]);
    $store = Store::factory()->create();
    $domain = app(DomainService::class)->add($store, 'www.shop.com');

    $domain = app(DomainService::class)->verify($domain);

    expect($domain->status)->toBe('active')
        ->and($domain->is_primary)->toBeTrue()
        ->and($domain->verified_at)->not->toBeNull()
        ->and($domain->last_error)->toBeNull();
});

test('an a record to our server ip also verifies', function () {
    fakeDns(['shop.com' => ['203.0.113.10']]);
    $domain = app(DomainService::class)->add(Store::factory()->create(), 'shop.com');

    expect(app(DomainService::class)->verify($domain)->status)->toBe('active');
});

test('verification explains why a domain is not ready', function (array $dns, string $expected) {
    fakeDns($dns);
    $domain = app(DomainService::class)->add(Store::factory()->create(), 'www.shop.com');

    $domain = app(DomainService::class)->verify($domain);

    expect($domain->status)->toBe('pending')->and($domain->last_error)->toContain($expected)->and($domain->is_primary)->toBeFalse();
})->with([
    'no records yet' => [[], 'could not find DNS'],
    'points elsewhere' => [['www.shop.com' => ['192.0.2.50']], 'instead of us'],
]);

test('only an active domain can be primary and removing the primary promotes another', function () {
    fakeDns(['www.a.com' => ['203.0.113.10'], 'www.b.com' => ['203.0.113.10']]);
    $store = Store::factory()->create();
    $service = app(DomainService::class);
    $a = $service->verify($service->add($store, 'www.a.com'));
    $b = $service->verify($service->add($store, 'www.b.com'));
    $pending = $service->add($store, 'www.c.com');

    expect(fn () => $service->makePrimary($pending))->toThrow(ValidationException::class);

    $service->makePrimary($b->refresh());
    expect($a->refresh()->is_primary)->toBeFalse()->and($b->refresh()->is_primary)->toBeTrue();

    $service->remove($b);
    expect($a->refresh()->is_primary)->toBeTrue();
});

test('the settings screen adds checks and removes domains for the owner only', function () {
    fakeDns(['www.shop.com' => ['203.0.113.10']]);
    $store = actingAsOwner($this);

    $this->get(route('settings.domains.index'))->assertOk()->assertInertia(fn ($p) => $p->component('settings/domains')->where('serverReady', true));
    $this->post(route('settings.domains.store'), ['hostname' => 'www.shop.com'])->assertSessionHasNoErrors();
    $this->post(route('settings.domains.store'), ['hostname' => 'nope'])->assertSessionHasErrors('hostname');

    $domain = Domain::query()->first();
    $this->post(route('settings.domains.verify', $domain))->assertRedirect();
    expect($domain->refresh()->status)->toBe('active');

    $foreign = Store::factory()->create()->domains()->create(['hostname' => 'www.other.com', 'status' => 'pending']);
    $this->post(route('settings.domains.verify', $foreign))->assertNotFound();
    $this->delete(route('settings.domains.destroy', $foreign))->assertNotFound();

    $this->delete(route('settings.domains.destroy', $domain))->assertRedirect();
    expect($store->domains()->count())->toBe(0);
});

test('caddy only gets approval for active connected domains', function () {
    $store = Store::factory()->create();
    $store->domains()->create(['hostname' => 'live.shop.com', 'status' => 'active']);
    $store->domains()->create(['hostname' => 'waiting.shop.com', 'status' => 'pending']);
    $ask = fn (array $query) => $this->get(route('internal.caddy.ask', $query));

    $ask(['token' => 'test-ask-token', 'domain' => 'live.shop.com'])->assertOk();
    $ask(['token' => 'test-ask-token', 'domain' => 'LIVE.shop.com'])->assertOk();
    $ask(['token' => 'test-ask-token', 'domain' => 'waiting.shop.com'])->assertNotFound();
    $ask(['token' => 'test-ask-token', 'domain' => 'random.com'])->assertNotFound();
    $ask(['token' => 'test-ask-token', 'domain' => 'localhost'])->assertNotFound();
    $ask(['token' => 'test-ask-token'])->assertNotFound();
    $ask(['token' => 'wrong', 'domain' => 'live.shop.com'])->assertNotFound();
    $ask(['domain' => 'live.shop.com'])->assertNotFound();
});

test('the ask endpoint is off when no token is configured', function () {
    config(['storefolks.domains.caddy_ask_token' => null]);
    Store::factory()->create()->domains()->create(['hostname' => 'live.shop.com', 'status' => 'active']);

    $this->get(route('internal.caddy.ask', ['token' => '', 'domain' => 'live.shop.com']))->assertNotFound();
});

test('the ask endpoint answers on loopback hosts as caddy calls it', function () {
    Store::factory()->create()->domains()->create(['hostname' => 'live.shop.com', 'status' => 'active']);

    $this->get('http://127.0.0.1:8000/internal/caddy/ask?token=test-ask-token&domain=live.shop.com')->assertOk();
});
