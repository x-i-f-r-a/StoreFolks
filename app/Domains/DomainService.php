<?php

namespace App\Domains;

use App\Models\Domain;
use App\Models\Store;
use App\Support\Hosts;
use Illuminate\Validation\ValidationException;

class DomainService
{
    public function __construct(private DomainProvisioner $provisioner) {}

    public function add(Store $store, string $input): Domain
    {
        $hostname = $this->normalise($input);

        if ($store->domains()->count() >= (int) config('storefolks.domains.max_per_store')) {
            throw ValidationException::withMessages(['hostname' => 'You can connect up to '.config('storefolks.domains.max_per_store').' domains.']);
        }

        if ($why = app(\App\Billing\Billing::class)->refusal($store, 'domains')) {
            throw ValidationException::withMessages(['hostname' => $why]);
        }

        $this->assertAllowed($hostname);

        return $store->domains()->create(['hostname' => $hostname, 'status' => 'pending']);
    }

    /** Re-check DNS. Activates the domain, or records why it is not ready. */
    public function verify(Domain $domain): Domain
    {
        $check = $this->provisioner->check($domain);

        $domain->forceFill([
            'last_checked_at' => now(),
            'status' => $check->ok ? 'active' : 'pending',
            'last_error' => $check->error,
            'verified_at' => $check->ok ? ($domain->verified_at ?? now()) : $domain->verified_at,
        ])->save();

        // The first active domain becomes primary automatically.
        if ($check->ok && ! $domain->store->domains()->where('is_primary', true)->exists()) {
            $domain->update(['is_primary' => true]);
        }

        return $domain;
    }

    public function makePrimary(Domain $domain): void
    {
        if (! $domain->isActive()) {
            throw ValidationException::withMessages(['domain' => 'Only a connected domain can be the primary domain.']);
        }

        $domain->store->domains()->update(['is_primary' => false]);
        $domain->update(['is_primary' => true]);
    }

    public function remove(Domain $domain): void
    {
        $wasPrimary = $domain->is_primary;
        $store = $domain->store;

        $this->provisioner->release($domain);
        $domain->delete();

        if ($wasPrimary) {
            $store->domains()->where('status', 'active')->oldest('id')->first()?->update(['is_primary' => true]);
        }
    }

    /** @return array{type: string, name: string, value: string, note: string|null} */
    public function instructions(string $hostname): array
    {
        return $this->provisioner->instructions($hostname);
    }

    public function normalise(string $input): string
    {
        $host = strtolower(trim($input));
        $host = preg_replace('#^https?://#', '', $host);
        $host = explode('/', $host)[0];

        return Hosts::normalise($host);
    }

    private function assertAllowed(string $hostname): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['hostname' => $message]);

        if (strlen($hostname) > 253 || ! preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $hostname)) {
            $fail('Enter a valid domain such as www.yourshop.com.');
        }

        if (filter_var($hostname, FILTER_VALIDATE_IP)) {
            $fail('Enter a domain name, not an IP address.');
        }

        $store = Hosts::storeDomain();
        $app = Hosts::appHost();

        if ($hostname === $app || $hostname === $store || str_ends_with($hostname, '.'.$store) || str_ends_with($hostname, '.'.$app)) {
            $fail('This domain cannot be used. Your free address already works.');
        }

        if (Domain::query()->where('hostname', $hostname)->exists()) {
            $fail('This domain is already connected to a store.');
        }
    }
}
