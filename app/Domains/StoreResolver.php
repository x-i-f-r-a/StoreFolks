<?php

namespace App\Domains;

use App\Models\Domain;
use App\Models\Store;
use App\Support\Hosts;

/**
 * Maps a request host to a store: either {slug}.{store_domain} or an active custom domain.
 */
class StoreResolver
{
    public function forHost(string $host): ?Store
    {
        $host = Hosts::normalise($host);

        if ($host === '' || Hosts::isAppHost($host)) {
            return null;
        }

        $base = Hosts::storeDomain();

        if ($base !== '' && str_ends_with($host, '.'.$base)) {
            $slug = substr($host, 0, -strlen('.'.$base));

            if ($slug !== '' && ! str_contains($slug, '.')) {
                return Store::query()->where('slug', $slug)->where('status', 'active')->whereNotNull('onboarded_at')->first();
            }

            return null;
        }

        $domain = Domain::query()->where('hostname', $host)->where('status', 'active')->with('store')->first();

        return $domain?->store && $domain->store->status === 'active' ? $domain->store : null;
    }

    /** Hostname customers should land on: the primary active custom domain, else the free address. */
    public function canonicalHost(Store $store): string
    {
        $primary = $store->domains()->where('status', 'active')->where('is_primary', true)->value('hostname');

        return $primary ?? $store->domain();
    }
}
