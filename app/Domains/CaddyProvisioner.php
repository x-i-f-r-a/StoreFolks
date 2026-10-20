<?php

namespace App\Domains;

use App\Models\Domain;

/**
 * Caddy issues certificates itself on the first HTTPS request, after asking
 * our /internal/caddy/ask endpoint. All we do is check that DNS points here.
 */
class CaddyProvisioner implements DomainProvisioner
{
    /** Second-level public suffixes common in India and elsewhere, so co.in counts as one label. */
    private const TWO_PART_SUFFIXES = ['co.in', 'org.in', 'net.in', 'gov.in', 'ac.in', 'firm.in', 'gen.in', 'ind.in', 'co.uk', 'com.au', 'co.nz', 'co.za'];

    public function __construct(private DnsResolver $dns) {}

    public function instructions(string $hostname): array
    {
        $ip = config('storefolks.domains.server_ip');
        $target = config('storefolks.domains.cname_target');

        if ($this->isApex($hostname)) {
            return [
                'type' => 'A',
                'name' => '@',
                'value' => (string) $ip,
                'note' => 'Also remove any other A or AAAA records for this domain. We recommend connecting www as well, as a CNAME to '.$target.'.',
            ];
        }

        return [
            'type' => 'CNAME',
            'name' => explode('.', $hostname)[0],
            'value' => (string) $target,
            'note' => null,
        ];
    }

    public function check(Domain $domain): DomainCheck
    {
        $expected = $this->expectedIps();

        if ($expected === []) {
            return DomainCheck::failed('Custom domains are not configured on this server yet.');
        }

        $actual = $this->dns->ips($domain->hostname);

        if ($actual === []) {
            return DomainCheck::failed('We could not find DNS records for this domain yet. DNS changes can take up to a few hours.');
        }

        if (array_intersect($actual, $expected) === []) {
            return DomainCheck::failed('This domain points to '.implode(', ', $actual).' instead of us. Check the record you created. If you use Cloudflare, turn the proxy (orange cloud) off.');
        }

        return DomainCheck::ok();
    }

    public function release(Domain $domain): void
    {
        // Caddy keeps no per-domain state we must clean up; the ask endpoint simply stops approving it.
    }

    /** @return array<int, string> */
    private function expectedIps(): array
    {
        $ips = array_filter([config('storefolks.domains.server_ip')]);

        if ($target = config('storefolks.domains.cname_target')) {
            $ips = array_merge($ips, $this->dns->ips($target));
        }

        return array_values(array_unique($ips));
    }

    private function isApex(string $hostname): bool
    {
        $labels = explode('.', $hostname);

        if (count($labels) <= 2) {
            return true;
        }

        return count($labels) === 3 && in_array(implode('.', array_slice($labels, 1)), self::TWO_PART_SUFFIXES, true);
    }
}
