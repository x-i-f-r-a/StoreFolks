<?php

namespace App\Apps\ShopifyImport;

use Generator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Reads a Shopify store through its Admin API. Only a *.myshopify.com address is ever called (so the merchant cannot
 * point us at another server), and pagination links are followed only while they stay on that address.
 */
class ShopifyClient
{
    public const VERSION = '2025-10';

    private ?string $token;

    public function __construct(private string $domain, ?string $token, private ?string $clientId = null, private ?string $clientSecret = null)
    {
        if (! self::validDomain($domain)) {
            throw new ShopifyFailed('Enter the store address as yourstore.myshopify.com.');
        }

        $this->token = $token ?: null;
    }

    public static function validDomain(string $domain): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,60}\.myshopify\.com$/', $domain);
    }

    public static function cleanDomain(string $input): string
    {
        $input = strtolower(trim($input));
        $input = preg_replace('#^https?://#', '', $input) ?? '';

        return rtrim(explode('/', $input)[0], '.');
    }

    /** Check the credentials and return the shop's name. */
    public function shop(): string
    {
        return (string) ($this->request('/shop.json')->json('shop.name') ?: $this->domain);
    }

    /**
     * Every item of a list, page after page.
     *
     * @param  array<string, mixed>  $query
     */
    public function each(string $path, string $key, array $query = [], int $max = 5000): Generator
    {
        $count = 0;
        $url = $this->base().$path.'?'.http_build_query($query + ['limit' => 250]);

        while ($url !== null && $count < $max) {
            $response = $this->request($url, absolute: true);

            foreach ((array) $response->json($key, []) as $item) {
                if ($count++ >= $max) {
                    return;
                }

                yield $item;
            }

            $url = $this->next($response);
        }
    }

    /** @return array<string, mixed> */
    public function get(string $path, array $query = []): array
    {
        return (array) $this->request($path.($query ? '?'.http_build_query($query) : ''))->json();
    }

    private function base(): string
    {
        return "https://{$this->domain}/admin/api/".self::VERSION;
    }

    private function token(): string
    {
        if ($this->token) {
            return $this->token;
        }

        if (! $this->clientId || ! $this->clientSecret) {
            throw new ShopifyFailed('Add an Admin API access token, or the client ID and secret of an app from the Shopify Dev Dashboard.');
        }

        // Apps made in the Dev Dashboard swap their client id and secret for a token that lasts about a day: plenty for one import.
        $response = Http::timeout(20)->acceptJson()->asJson()->post("https://{$this->domain}/admin/oauth/access_token", ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret, 'grant_type' => 'client_credentials']);

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new ShopifyFailed('Shopify did not accept the client ID and secret. Check them, and that the app is installed on this store.');
        }

        return $this->token = (string) $response->json('access_token');
    }

    private function request(string $path, bool $absolute = false, int $attempt = 1): Response
    {
        $url = $absolute ? $path : $this->base().$path;
        $response = Http::timeout(30)->withHeaders(['X-Shopify-Access-Token' => $this->token()])->acceptJson()->get($url);

        // Shopify asks callers to slow down now and then; wait the time it names and try again.
        if ($response->status() === 429 && $attempt <= 4) {
            usleep((int) min(8, max(1, (float) $response->header('Retry-After') ?: 2)) * 1_000_000);

            return $this->request($path, $absolute, $attempt + 1);
        }

        if (! $response->successful()) {
            $this->fail($response);
        }

        return $response;
    }

    private function next(Response $response): ?string
    {
        if (! preg_match('/<([^>]+)>;\s*rel="next"/', (string) $response->header('Link'), $m)) {
            return null;
        }

        // Only follow a link that stays on this store's own address.
        return parse_url($m[1], PHP_URL_HOST) === $this->domain && str_starts_with($m[1], 'https://') ? $m[1] : null;
    }

    private function fail(Response $response): never
    {
        report(new \RuntimeException("Shopify import: HTTP {$response->status()} ".mb_substr((string) $response->body(), 0, 300)));

        throw new ShopifyFailed(match (true) {
            $response->status() === 401 => 'Shopify did not accept the access token. Copy it again from the app in Shopify.',
            $response->status() === 403 => 'The Shopify app is missing a permission'.($response->json('errors') && is_string($response->json('errors')) ? ': '.$response->json('errors') : '. It needs read access to products, customers and orders (and all orders, to get more than the last 60 days).'),
            $response->status() === 404 => 'Shopify could not find that store. Check the address.',
            $response->status() >= 500 => 'Shopify is not responding right now. Try again in a few minutes.',
            default => 'Shopify refused the request (HTTP '.$response->status().').',
        });
    }
}
