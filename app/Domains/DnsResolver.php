<?php

namespace App\Domains;

/**
 * Thin wrapper around DNS lookups so tests can fake them.
 */
class DnsResolver
{
    /**
     * IPv4 addresses a hostname resolves to (following CNAMEs).
     *
     * @return array<int, string>
     */
    public function ips(string $hostname): array
    {
        $ips = @gethostbynamel($hostname);

        return $ips ?: [];
    }
}
