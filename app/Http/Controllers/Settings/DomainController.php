<?php

namespace App\Http\Controllers\Settings;

use App\Domains\DomainService;
use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DomainController extends Controller
{
    public function __construct(private DomainService $domains) {}

    public function index(Request $request): Response
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        return Inertia::render('settings/domains', [
            'freeAddress' => $store->domain(),
            'domains' => $store->domains()->orderByDesc('is_primary')->oldest('id')->get()->map(fn (Domain $d) => [
                ...$d->only(['id', 'hostname', 'status', 'is_primary', 'last_error', 'last_checked_at']),
                'instructions' => $this->domains->instructions($d->hostname),
            ]),
            'serverReady' => filled(config('storefolks.domains.server_ip')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['hostname' => ['required', 'string', 'max:300']]);

        $this->domains->add($request->attributes->get('store'), $data['hostname']);

        return back()->toast('Domain added. Create the DNS record shown below, then check the connection.');
    }

    public function verify(Domain $domain): RedirectResponse
    {
        $this->authorizeDomain($domain);

        $domain = $this->domains->verify($domain);

        return $domain->isActive()
            ? back()->toast('Domain connected. Your store is live on it.')
            : back()->toast('Not connected yet.', 'warning');
    }

    public function primary(Domain $domain): RedirectResponse
    {
        $this->authorizeDomain($domain);

        $this->domains->makePrimary($domain);

        return back()->toast('Primary domain updated.');
    }

    public function destroy(Domain $domain): RedirectResponse
    {
        $this->authorizeDomain($domain);

        $this->domains->remove($domain);

        return back()->toast('Domain removed.');
    }

    /** Domains are not store-scoped models, so check ownership explicitly. */
    private function authorizeDomain(Domain $domain): void
    {
        abort_unless($domain->store_id === request()->attributes->get('store')->id, 404);
    }
}
