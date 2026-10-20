<?php

namespace App\Domains;

use App\Models\Domain;

/**
 * How a custom domain gets connected, verified and given a certificate.
 * Implemented by Caddy today; a Cloudflare for SaaS implementation can replace
 * it later without touching the admin screens or the storefront.
 */
interface DomainProvisioner
{
    /**
     * DNS records the merchant must create.
     *
     * @return array{type: string, name: string, value: string, note: string|null}
     */
    public function instructions(string $hostname): array;

    /** Decide whether the domain is correctly connected. */
    public function check(Domain $domain): DomainCheck;

    /** Called when a domain is removed (e.g. to revoke at a CDN). Caddy needs nothing. */
    public function release(Domain $domain): void;
}
