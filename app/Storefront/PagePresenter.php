<?php

namespace App\Storefront;

use App\Models\Page;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Packages\CustomBlocks;
use App\Packages\ThemeStyle;
use App\Platform\Apps\AppRegistry;
use App\Platform\Apps\Extensions;

/**
 * Builds everything the storefront renderer needs for one page, from the
 * published version only. Drafts are never served.
 */
class PagePresenter
{
    public function __construct(
        private LinkResolver $links,
        private SectionDataLoader $loader,
        private CartService $cart,
        private CustomerAccounts $accounts,
        private Seo $seo,
        private Extensions $extensions,
        private AppRegistry $apps,
    ) {}

    /**
     * @param  array<string, mixed>  $context  Data for system sections (product, listing, cart...).
     * @param  array{title?: string, description?: string|null, noindex?: bool, image?: string|null}  $seo  Overrides for pages whose title comes from their content.
     * @return array<string, mixed>
     */
    public function present(Store $store, Page $page, array $context = [], array $seo = []): array
    {
        $theme = StoreTheme::query()->first();
        $schema = $page->publishedVersion?->schema ?? PageSchema::empty();
        $sections = $this->resolveAll($this->withApps($page->type, $schema['sections'] ?? [], $store->id));

        return [
            ...$this->shell($store, $theme),
            'page' => [
                'title' => $seo['title'] ?? $page->title,
                'seoTitle' => $seo['title'] ?? $page->seo_title ?: ($page->type === 'home' ? $store->name : $page->title.' - '.$store->name),
                'seoDescription' => $seo['description'] ?? $page->seo_description,
                'type' => $page->type,
                'sections' => $sections,
            ],
            'context' => $context,
            'data' => $this->loader->load($sections, $context),
            // What analytics apps want reported for this page (empty unless one is on).
            'tracking' => $this->extensions->tracking($page->type, $context, $store->id),
            // Definitions of the installed blocks this page uses, so the browser can draw them.
            'blocks' => CustomBlocks::definitions(array_values(array_unique(array_filter(array_column($sections, 'type'), fn ($t) => str_contains((string) $t, '/'))))),
            // Read by the server-rendered <head> (storefront.blade.php); search engines see it without JavaScript.
            'seo' => $this->seo->build($store, $page, $context, $seo, $theme),
        ];
    }

    /**
     * Store identity, design tokens, shared header and footer, and the cart count.
     *
     * @return array<string, mixed>
     */
    public function shell(Store $store, ?StoreTheme $theme = null): array
    {
        $theme ??= StoreTheme::query()->first();
        $regions = $theme?->regions ?? StarterContent::regions($store);

        $tokens = ThemeTokens::resolve($theme?->tokens);

        return [
            // Contact details for the footer, only what the merchant filled in.
            'store' => ['name' => $store->name, 'phone' => $store->phone, 'email' => $store->setting('order_notification_email') ?: null, 'city' => $store->city],
            'fonts' => [
                'heading' => FontCatalog::stack($tokens['headingFont']),
                'body' => FontCatalog::stack($tokens['bodyFont']),
                'url' => FontCatalog::url($tokens),
            ],
            'tokens' => $tokens,
            'themeStyle' => ThemeStyle::forSlug($theme?->theme_slug),
            'regions' => [
                'announcement_bar' => $this->region($regions['announcement_bar'] ?? null),
                'header' => $this->region($regions['header'] ?? null),
                'footer' => $this->region($regions['footer'] ?? null),
            ],
            'cart' => ['count' => $this->cart->count(), 'quote' => $this->cart->quote($store)],
            // The shopper's language and currency, and the wording for it.
            'locale' => app(Locale::class)->forRequest($store, request()),
            // Floating pieces apps add to every page, such as a chat button.
            'widgets' => [
                ...app(\App\Platform\Apps\Extensions::class)->widgets($store->id),
                // A demo store says so, and points to the way to start a real one.
                ...($store->setting('demo_store') ? [['type' => 'demo_notice', 'props' => ['url' => rtrim((string) config('app.url'), '/').'/register']]] : []),
            ],
            // Small facts apps share with every page (a wishlist, for one).
            'apps' => (object) app(\App\Platform\Apps\Extensions::class)->shared($store->id),
            // Account state for the header's account icon; never the shopper's details beyond their first name.
            'customer' => [
                'accounts' => $this->accounts->mode($store),
                'name' => $this->accounts->current()?->first_name,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $region
     * @return array<string, mixed>|null
     */
    private function region(?array $region): ?array
    {
        if (! $region) {
            return null;
        }

        $props = $this->links->resolve($region['props'] ?? []);

        // The header menu and the footer links: never show an entry that goes nowhere.
        foreach (['links', 'social'] as $key) {
            if (is_array($props[$key] ?? null)) {
                $props[$key] = $this->links->pruneMenu($props[$key]);
            }
        }

        if (is_array($props['columns'] ?? null)) {
            $props['columns'] = array_map(fn ($column) => is_array($column) && is_array($column['links'] ?? null)
                ? ['links' => $this->links->pruneMenu($column['links'])] + $column
                : $column, $props['columns']);
        }

        $region['props'] = $props;
        $region['variant'] = BlockCatalog::canonicalVariant($region['type'] ?? '', $region['variant'] ?? '');

        return $region;
    }

    /**
     * Apps' part in a page: leave out sections from apps that are off for this store, and add the
     * sections apps ask to have at the page's slots (unless the merchant already placed one).
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function withApps(string $pageType, array $sections, int $storeId): array
    {
        $hidden = $this->apps->hiddenBlocks($storeId);
        $sections = array_values(array_filter($sections, fn ($s) => ! in_array($s['type'] ?? '', $hidden, true)));

        $slots = match ($pageType) {
            'product' => ['product.after_main' => 'product_main', 'product.end' => null],
            default => [],
        };

        foreach ($slots as $slot => $anchor) {
            foreach ($this->extensions->slot($slot, $storeId) as $template) {
                if (in_array($template['type'], array_column($sections, 'type'), true)) {
                    continue;
                }

                $section = $template + ['style' => [], 'props' => [], 'visibility' => ['mobile' => true, 'desktop' => true]];
                $section['id'] = 'slot-'.$template['type'];
                $at = $anchor ? array_search($anchor, array_column($sections, 'type'), true) : false;

                $at === false ? array_push($sections, $section) : array_splice($sections, $at + 1, 0, [$section]);
            }
        }

        return $sections;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function resolveAll(array $sections): array
    {
        return array_map(function (array $section) {
            $section['props'] = $this->links->resolve($section['props'] ?? []);

            return $section;
        }, $sections);
    }
}
