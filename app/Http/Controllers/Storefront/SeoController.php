<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Storefront\Seo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Per-store sitemap.xml and robots.txt, always on the store's own primary address. */
class SeoController
{
    public function __construct(private Seo $seo) {}

    public function sitemap(Request $request): Response
    {
        /** @var Store $store */
        $store = $request->attributes->get('storefront.store');
        $base = $this->seo->baseUrl($store);
        $urls = [];

        $home = Page::query()->where('type', 'home')->whereNotNull('published_version_id')->first(['id', 'updated_at']);
        $urls[] = ['loc' => $base.'/', 'lastmod' => $home?->updated_at];

        foreach (Page::query()->where('type', 'page')->whereNotNull('published_version_id')->orderBy('slug')->get(['slug', 'updated_at']) as $page) {
            $urls[] = ['loc' => $base.'/pages/'.$page->slug, 'lastmod' => $page->updated_at];
        }

        foreach (Category::query()->where('is_visible', true)->orderBy('slug')->get(['slug', 'updated_at']) as $category) {
            $urls[] = ['loc' => $base.'/categories/'.$category->slug, 'lastmod' => $category->updated_at];
        }

        Product::query()->where('status', 'active')->with('images')->orderBy('id')
            ->chunkById(500, function ($products) use (&$urls, $base) {
                foreach ($products as $product) {
                    $urls[] = [
                        'loc' => $base.'/products/'.$product->slug,
                        'lastmod' => $product->updated_at,
                        'images' => $product->images->take(5)->map(fn ($i) => $i->url)->filter()->values()->all(),
                    ];
                }
            });

        // Google reads at most 50,000 addresses per sitemap; far beyond a small store, so one file is enough for now.
        $urls = array_slice($urls, 0, 50000);

        return response()
            ->view('seo.sitemap', ['urls' => $urls, 'base' => $base], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function robots(Request $request): Response
    {
        /** @var Store $store */
        $store = $request->attributes->get('storefront.store');

        // Demo stores are sample content: search engines stay out.
        if ($store->setting('demo_store')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $lines = [
            'User-agent: *',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /account',
            'Disallow: /orders/',
            'Disallow: /search',
            'Allow: /',
            '',
            'Sitemap: '.$this->seo->baseUrl($store).'/sitemap.xml',
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** robots.txt for the platform's own site: the landing page may be indexed, the merchant dashboard never. */
    public function platformRobots(): Response
    {
        $private = ['dashboard', 'onboarding', 'orders', 'products', 'customers', 'discounts', 'categories', 'inventory', 'online-store', 'analytics', 'settings', 'search'];
        $lines = ['User-agent: *', ...array_map(fn ($p) => "Disallow: /$p", $private), 'Allow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
