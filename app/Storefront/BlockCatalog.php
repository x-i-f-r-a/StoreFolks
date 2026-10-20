<?php

namespace App\Storefront;

use App\Packages\CustomBlocks;
use App\Platform\Apps\AppRegistry;
use App\Support\CurrentStore;

/**
 * Server-side list of block types and their layout variants. The React block
 * registry (resources/js/storefront/blocks) is the source of truth for fields
 * and rendering; a test keeps this list in sync with it.
 */
class BlockCatalog
{
    /** Blocks that sit in the page body, in any order. */
    public const SECTIONS = [
        'slideshow' => ['full', 'split', 'cards', 'centered', 'thumbs'],
        'hero' => ['split', 'overlay', 'centered', 'split_reverse', 'floating', 'panel', 'statement'],
        'collection_list' => ['circles', 'tiles', 'cards', 'showcase', 'links'],
        'product_grid' => ['grid', 'carousel', 'featured', 'tabs', 'bento', 'compact', 'showcase'],
        'promo_banners' => ['two_up', 'three_up', 'mosaic', 'cards', 'wide'],
        'deal_countdown' => ['banner', 'split', 'strip', 'hero', 'minimal'],
        'image_text' => ['left', 'right', 'overlay', 'overlap', 'boxed', 'stacked'],
        'feature_columns' => ['icons', 'numbered', 'cards', 'split', 'tiles', 'timeline'],
        'trust_badges' => ['row', 'cards', 'strip', 'bar', 'icons', 'pills'],
        'marquee_text' => ['bold', 'outline', 'strip'],
        'image_gallery' => ['grid', 'masonry', 'carousel', 'strip', 'bento'],
        'video' => ['inline', 'hero', 'side'],
        'testimonials' => ['cards', 'single', 'carousel', 'stars', 'wall', 'summary'],
        'brand_logos' => ['row', 'marquee', 'grid', 'cards', 'dark'],
        'newsletter' => ['banner', 'card', 'inline', 'split', 'floating', 'slim'],
        'faq' => ['accordion', 'two_column', 'list', 'cards', 'sidebar'],
        'rich_text' => ['narrow', 'wide', 'side_heading', 'callout', 'columns', 'quote'],
        'stats' => ['row', 'cards', 'large'],
        'product_spotlight' => ['split', 'card', 'minimal'],
        'contact_info' => ['cards', 'split', 'simple'],
        'collage' => ['offset', 'trio', 'words'],
        'menu_list' => ['ordering', 'rows', 'photos', 'elegant'],
    ];

    /** Blocks shared by every page (edited once). The key is also the editor region name. */
    public const REGIONS = [
        'announcement_bar' => ['static', 'rotating', 'marquee'],
        'header' => ['classic', 'centered', 'mega', 'minimal', 'bold'],
        'footer' => ['simple', 'columns', 'newsletter', 'social'],
    ];

    /** Older layout names kept working for pages saved before the names changed. */
    private const ALIASES = [
        'header' => ['left' => 'classic', 'compact' => 'minimal'],
    ];

    /**
     * Essential commerce sections. Each belongs to exactly one page type and
     * must stay on it: the merchant can restyle and re-layout them, not remove them.
     */
    public const SYSTEM = [
        'product_main' => ['page' => 'product', 'variants' => ['gallery_left', 'gallery_stack', 'gallery_below']],
        'product_listing' => ['page' => 'category', 'variants' => ['grid', 'compact', 'list']],
        'cart_view' => ['page' => 'cart', 'variants' => ['page', 'compact', 'minimal']],
        'checkout_form' => ['page' => 'checkout', 'variants' => ['single', 'split', 'steps']],
        'order_status' => ['page' => 'order_status', 'variants' => ['simple', 'receipt', 'friendly']],
        'customer_auth' => ['page' => 'login', 'variants' => ['split', 'centered', 'minimal']],
        'account_area' => ['page' => 'account', 'variants' => ['sidebar', 'tabs', 'cards']],
    ];

    /** Page types whose layout is a template the storefront fills with data. */
    public const SYSTEM_PAGES = ['product', 'category', 'cart', 'checkout', 'order_status', 'login', 'account'];

    /** @var array<string, array<int, string>> */
    private static array $extra = [];

    /**
     * Run $check with more block types accepted, then put things back. Used to validate a theme that
     * ships its own blocks before any store has them installed.
     *
     * @param  array<string, array<int, string>>  $types
     */
    public static function withExtra(array $types, \Closure $check): mixed
    {
        $previous = self::$extra;
        self::$extra = $types;

        try {
            return $check();
        } finally {
            self::$extra = $previous;
        }
    }

    /** @return array<string, array<int, string>> */
    public static function all(): array
    {
        return self::SECTIONS + app(AppRegistry::class)->blocks() + self::REGIONS + array_map(fn ($s) => $s['variants'], self::SYSTEM);
    }

    /**
     * Section types a given page type may contain.
     *
     * @return array<string, array<int, string>>
     */
    public static function allowedFor(string $pageType): array
    {
        // Built-in sections, the declarative blocks this store has installed, and (only while a theme package is
        // being checked) the blocks that theme brings with it.
        $allowed = self::SECTIONS + CustomBlocks::variants() + self::$extra;

        // Sections that apps contribute, only while the app is on for this store.
        $registry = app(AppRegistry::class);
        $storeId = app(CurrentStore::class)->id();
        $hidden = $storeId ? $registry->hiddenBlocks($storeId) : array_keys($registry->blocks());
        $allowed += array_diff_key($registry->blocks(), array_flip($hidden));

        foreach (self::SYSTEM as $type => $def) {
            if ($def['page'] === $pageType) {
                $allowed[$type] = $def['variants'];
            }
        }

        return $allowed;
    }

    /** The system section a page type must contain, if any. */
    public static function requiredFor(string $pageType): ?string
    {
        foreach (self::SYSTEM as $type => $def) {
            if ($def['page'] === $pageType) {
                return $type;
            }
        }

        return null;
    }

    public static function hasVariant(string $type, string $variant): bool
    {
        return in_array($variant, self::all()[$type] ?? [], true);
    }

    /** Map an older layout name to its current one. */
    public static function canonicalVariant(string $type, string $variant): string
    {
        return self::ALIASES[$type][$variant] ?? $variant;
    }
}
