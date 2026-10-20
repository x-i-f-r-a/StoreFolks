<?php

namespace App\Storefront;

use App\Domains\StoreResolver;
use App\Models\Page;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Support\Media;
use Illuminate\Support\Str;

/**
 * Everything a search engine or a link preview reads from a storefront page: title, description,
 * canonical address, robots rule, Open Graph and Twitter tags, and schema.org JSON-LD.
 * Rendered into <head> on the server, so it works without JavaScript.
 */
class Seo
{
    /** Pages with nothing for search engines: personal, transactional or endless combinations. */
    private const PRIVATE_TYPES = ['cart', 'checkout', 'login', 'account', 'order_status'];

    public function __construct(private StoreResolver $resolver) {}

    /**
     * @param  array<string, mixed>  $context
     * @param  array{title?: string, description?: string|null, noindex?: bool, image?: string|null}  $overrides
     * @return array<string, mixed>
     */
    public function build(Store $store, Page $page, array $context, array $overrides, ?StoreTheme $theme = null): array
    {
        $base = $this->baseUrl($store);
        $title = $overrides['title'] ?? ($page->seo_title ?: ($page->type === 'home' ? $store->name : $page->title.' - '.$store->name));
        $description = $overrides['description'] ?? $page->seo_description;
        $product = $page->type === 'product' ? ($context['product'] ?? null) : null;
        $listing = $context['listing'] ?? null;
        $logo = $this->logo($store, $theme);

        $image = $overrides['image']
            ?? ($product['images'][0]['url'] ?? null)
            ?? ($listing['image'] ?? null)
            ?? ($listing['products'][0]['image'] ?? null)
            ?? $logo;

        // Demo stores copy sample products over many stores: they must never compete with a real one in search.
        $noindex = ($overrides['noindex'] ?? false) || in_array($page->type, self::PRIVATE_TYPES, true) || (bool) $store->setting('demo_store');

        return [
            'title' => $title,
            'description' => $description ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description))), 160, '') : null,
            'canonical' => $this->canonical($base),
            'robots' => $noindex ? 'noindex, follow' : 'index, follow',
            'siteName' => $store->name,
            'type' => $product ? 'product' : 'website',
            'image' => $this->absolute($image, $base),
            'price' => $product ? $this->priceRange($product)[0] : null,
            'verification' => $store->setting('google_site_verification') ?: null,
            'jsonLd' => $noindex ? [] : array_values(array_filter([
                $page->type === 'home' ? $this->organization($store, $base, $logo) : null,
                $page->type === 'home' ? $this->website($store, $base) : null,
                $product ? $this->product($store, $product, $base) : null,
                $product ? $this->breadcrumbs($base, array_filter([$product['category'] ?? null, ['title' => $product['title'], 'href' => null]])) : null,
                $page->type === 'category' && $listing && $listing['q'] === null ? $this->breadcrumbs($base, [['title' => $listing['title'], 'href' => null]]) : null,
            ])),
        ];
    }

    public function baseUrl(Store $store): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.$this->resolver->canonicalHost($store);
    }

    /** One address per page: the primary domain, no tracking or filter parameters, only the page number. */
    private function canonical(string $base): string
    {
        $path = trim(request()->path(), '/');
        $page = (int) request()->query('page', 1);

        return $base.'/'.$path.($page > 1 ? '?page='.$page : '');
    }

    private function logo(Store $store, ?StoreTheme $theme): ?string
    {
        $path = $theme?->regions['header']['props']['logo']['path'] ?? null;

        return is_string($path) && str_starts_with($path, "stores/{$store->id}/") ? Media::url($path) : null;
    }

    private function absolute(?string $url, string $base): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : $base.'/'.ltrim($url, '/');
    }

    /** @return array<string, mixed> */
    private function organization(Store $store, string $base, ?string $logo): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $store->name,
            'url' => $base.'/',
            'logo' => $logo,
            'telephone' => $store->phone ? '+91'.$store->phone : null,
            'address' => $store->city ? array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $store->address_line,
                'addressLocality' => $store->city,
                'addressRegion' => $store->state,
                'postalCode' => $store->pincode,
                'addressCountry' => 'IN',
            ]) : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function website(Store $store, string $base): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $store->name,
            'url' => $base.'/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $base.'/search?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $product  The product context the page renders.
     * @return array<string, mixed>
     */
    private function product(Store $store, array $product, string $base): array
    {
        $url = $this->canonical($base);
        $variants = $product['variants'] ?? [];
        $offer = fn (array $v) => [
            '@type' => 'Offer',
            'url' => $url,
            'priceCurrency' => 'INR',
            'price' => number_format($v['price'] / 100, 2, '.', ''),
            'availability' => $v['inStock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'sku' => $v['sku'] ?: null,
            'seller' => ['@type' => 'Organization', 'name' => $store->name],
        ];

        [$low, $high] = $this->priceRange($product);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['title'],
            'description' => $product['description'] ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($product['description']))), 5000, '') : null,
            'image' => array_values(array_filter(array_map(fn ($i) => $this->absolute($i['url'] ?? null, $base), $product['images'] ?? []))),
            'sku' => $variants[0]['sku'] ?? null,
            'brand' => ['@type' => 'Brand', 'name' => $product['vendor'] ?: $store->name],
            'url' => $url,
            // Real ratings and reviews only, and only when the product has some: Google rejects invented ones.
            'aggregateRating' => ! empty($product['rating']['count']) ? [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $product['rating']['avg'],
                'reviewCount' => (int) $product['rating']['count'],
                'bestRating' => '5',
                'worstRating' => '1',
            ] : null,
            'review' => ! empty($product['reviewSamples']) ? array_map(fn ($r) => array_filter([
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r['author']],
                'datePublished' => $r['date'],
                'name' => $r['title'],
                'reviewBody' => $r['body'],
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string) $r['rating'], 'bestRating' => '5', 'worstRating' => '1'],
            ]), $product['reviewSamples']) : null,
            'offers' => count($variants) > 1
                ? [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'INR',
                    'lowPrice' => $low,
                    'highPrice' => $high,
                    'offerCount' => count($variants),
                    'offers' => array_map(fn ($v) => array_filter($offer($v)), array_slice($variants, 0, 50)),
                ]
                : ($variants ? array_filter($offer($variants[0])) : null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array{0: ?string, 1: ?string}
     */
    private function priceRange(array $product): array
    {
        $prices = array_column($product['variants'] ?? [], 'price');

        return $prices ? [number_format(min($prices) / 100, 2, '.', ''), number_format(max($prices) / 100, 2, '.', '')] : [null, null];
    }

    /**
     * @param  array<int, array{title: string, href: ?string}>  $trail  Crumbs after Home; the last is the current page.
     * @return array<string, mixed>
     */
    private function breadcrumbs(string $base, array $trail): array
    {
        $items = [['title' => 'Home', 'href' => '/'], ...array_values($trail)];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($c, $i) => array_filter([
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['title'],
                'item' => $c['href'] ? $base.$c['href'] : null,
            ]), $items, array_keys($items)),
        ];
    }
}
