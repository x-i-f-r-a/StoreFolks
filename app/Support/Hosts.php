<?php

namespace App\Support;

/**
 * Knows which hostnames belong to the admin app and which can be stores.
 */
class Hosts
{
    public static function normalise(string $host): string
    {
        return rtrim(strtolower(preg_replace('/:\d+$/', '', trim($host))), '.');
    }

    /** Host of the admin app (from APP_URL). */
    public static function appHost(): string
    {
        return static::normalise((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    /** Base domain that free store addresses live under: {slug}.{storeDomain}. */
    public static function storeDomain(): string
    {
        return static::normalise((string) config('storefolks.store_domain'));
    }

    public static function isAppHost(string $host): bool
    {
        $host = static::normalise($host);

        if ($host === static::appHost()) {
            return true;
        }

        if (in_array($host, array_map([static::class, 'normalise'], (array) config('storefolks.extra_app_hosts')), true)) {
            return true;
        }

        // Local tooling (php artisan serve, tests) reaches the app on loopback hosts.
        return ! app()->isProduction() && in_array($host, ['localhost', '127.0.0.1'], true);
    }

    /** Regex fragment matching any host except the admin app host (for route domain constraints). */
    public static function storeHostPattern(): string
    {
        return '^(?!'.preg_quote(static::appHost(), '/').'$).+$';
    }
}
