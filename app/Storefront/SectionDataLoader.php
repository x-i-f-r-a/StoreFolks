<?php

namespace App\Storefront;

use App\Models\Category;
use App\Packages\CustomBlocks;
use App\Models\Product;
use App\Platform\Apps\Extensions;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Loads the store data each section needs in one server pass, so the
 * storefront never makes client-side request waterfalls.
 */
class SectionDataLoader
{
    public function __construct(private Extensions $extensions) {}

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<string, mixed>  $context  Page context, e.g. the product being viewed.
     * @return array<string, array<string, mixed>> Data keyed by section id.
     */
    public function load(array $sections, array $context = []): array
    {
        $data = [];

        foreach ($sections as $section) {
            $props = $section['props'] ?? [];
            $storeId = (int) app(CurrentStore::class)->id();

            // A section an app owns gets its data from that app (when the app is on for this store).
            $appData = $this->extensions->dataFor($section['type'], $props, $context, (int) app(CurrentStore::class)->id());

            if ($appData !== null) {
                $data[$section['id']] = $appData;

                continue;
            }

            $data[$section['id']] = match ($section['type']) {
                'product_grid' => ($section['variant'] ?? '') === 'tabs'
                    ? ['tabs' => $this->tabs($props)]
                    : ['products' => $this->products($props, $context)],
                'deal_countdown' => ['products' => $this->products($props + ['limit' => 4], $context)],
                // One product: the one picked, or the newest when none is.
                'product_spotlight' => ['products' => $this->products(
                    ['limit' => 1, 'source' => ! empty($props['product_ids']) ? 'selected' : 'newest', 'product_ids' => array_slice((array) ($props['product_ids'] ?? []), 0, 1)],
                    $context,
                )],
                'collection_list' => ['categories' => $this->categories($props)],
                'menu_list' => ['menu' => $this->menu($props)],
                default => $this->feeds($section['type'], $props, $context),
            } ?? [];

            // Apps may add to a section the core loads (the order type on a menu, say).
            $data[$section['id']] = array_merge($data[$section['id']], $this->extensions->extrasFor($section['type'], $props, $storeId));

            if ($data[$section['id']] === []) {
                unset($data[$section['id']]);
            }
        }

        return $data;
    }

    /**
     * Store data a block installed from a package asked for (products, categories). Anything else gets none.
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    private function feeds(string $type, array $props, array $context): ?array
    {
        if (! str_contains($type, '/')) {
            return null;
        }

        $feeds = CustomBlocks::feeds($type);

        return $feeds === [] ? null : array_filter([
            'products' => in_array('products', $feeds, true) ? $this->products($props, $context) : null,
            'categories' => in_array('categories', $feeds, true) ? $this->categories($props + ['source' => 'all']) : null,
        ], fn ($v) => $v !== null);
    }

    /**
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    public function products(array $props, array $context = []): array
    {
        $limit = max(1, min(24, (int) ($props['limit'] ?? 8)));

        $query = $this->cardQuery();
        $source = $props['source'] ?? 'newest';

        match ($source) {
            'category' => $query->whereHas('categories', fn (Builder $q) => $q->whereKey((int) ($props['category_id'] ?? 0)))->latest('id'),
            'selected' => $query->whereIn('id', array_map('intval', (array) ($props['product_ids'] ?? [])))->latest('id'),
            'related' => $query->whereIn('id', $relatedIds = $this->relatedIds((int) ($context['product']['id'] ?? 0), $limit)),
            default => $query->latest('id'),
        };

        $products = $query->limit($limit)->get();

        if (isset($relatedIds)) {
            $products = $products->sortBy(fn (Product $p) => array_search($p->id, $relatedIds, true))->values();
        }

        // The chosen category or products were deleted (or unpublished): show the newest products rather than a hole in the page.
        if ($products->isEmpty() && in_array($source, ['category', 'selected'], true)) {
            $products = $this->cardQuery()->latest('id')->limit($limit)->get();
        }

        return $this->cards($products);
    }

    /**
     * A whole menu: every visible category with its dishes, then anything not in a category. Capped so a big catalogue
     * cannot make the page heavy.
     *
     * @param  array<string, mixed>  $props
     * @return array<int, array{id: int|null, title: string, products: array<int, array<string, mixed>>}>
     */
    private function menu(array $props): array
    {
        $each = max(1, min(60, (int) ($props['limit'] ?? 40)));
        $menu = [];

        // Oldest first: a menu is made in the order it is read, starters before mains before desserts.
        foreach (Category::query()->where('is_visible', true)->orderBy('id')->limit(15)->get() as $category) {
            $products = $this->cards($this->cardQuery()->whereHas('categories', fn (Builder $q) => $q->whereKey($category->id))->orderBy('title')->limit($each)->get());

            if ($products !== []) {
                $menu[] = ['id' => $category->id, 'title' => $category->title, 'products' => $products];
            }
        }

        $loose = $this->cards($this->cardQuery()->whereDoesntHave('categories')->orderBy('title')->limit($each)->get());

        if ($loose !== []) {
            $menu[] = ['id' => null, 'title' => $menu === [] ? 'Menu' : 'More', 'products' => $loose];
        }

        return $menu;
    }

    /**
     * Tabs for a "products by category" section: each tab is a category and its products.
     *
     * @param  array<string, mixed>  $props
     * @return array<int, array{label: string, products: array<int, array<string, mixed>>}>
     */
    private function tabs(array $props): array
    {
        $limit = max(1, min(12, (int) ($props['limit'] ?? 8)));
        $tabs = [];

        foreach (array_slice((array) ($props['tabs'] ?? []), 0, 6) as $tab) {
            $id = (int) ($tab['category_id'] ?? 0);

            $products = $this->cards(
                $this->cardQuery()->when($id, fn (Builder $q) => $q->whereHas('categories', fn (Builder $c) => $c->whereKey($id)))->latest('id')->limit($limit)->get(),
            );

            $label = trim((string) ($tab['label'] ?? '')) ?: (Category::query()->whereKey($id)->value('title') ?? 'All');
            $tabs[] = ['label' => $label, 'products' => $products];
        }

        return $tabs;
    }

    /**
     * Category tiles. Each uses the category image, or the picture of its first product.
     *
     * @param  array<string, mixed>  $props
     * @return array<int, array{id: int, title: string, href: string, image: string|null, count: int}>
     */
    private function categories(array $props): array
    {
        if (($props['source'] ?? 'all') === 'custom') {
            return [];
        }

        $limit = max(1, min(24, (int) ($props['limit'] ?? 8)));

        $query = Category::query()->where('is_visible', true)->withCount('products')->orderBy('title');

        $categories = (clone $query)
            ->when(($props['source'] ?? 'all') === 'selected', fn ($q) => $q->whereIn('id', array_map('intval', (array) ($props['category_ids'] ?? []))))
            ->limit($limit)->get();

        // The chosen categories no longer exist: show the store's categories rather than an empty block.
        if ($categories->isEmpty() && ($props['source'] ?? 'all') === 'selected') {
            $categories = $query->limit($limit)->get();
        }

        return $categories->map(fn (Category $c) => [
            'id' => $c->id,
            'title' => $c->title,
            'href' => '/categories/'.$c->slug,
            'image' => $c->image_url ?: $c->products()->where('status', 'active')->first()?->images()->first()?->url,
            'count' => (int) $c->products_count,
        ])->all();
    }

    /** Base query for product cards: active products with price range and stock. */
    public function cardQuery(): Builder
    {
        return Product::query()
            ->where('status', 'active')
            ->with('images')
            ->with(['variants:id,product_id'])
            ->withMin('variants as price_min', 'price')
            ->withMin('variants as compare_min', 'compare_at_price')
            ->withSum('variants as stock_total', 'inventory_quantity')
            ->withCount(['variants as untracked_count' => fn (Builder $q) => $q->where('track_inventory', false)->orWhere('allow_backorder', true)]);
    }

    /** @param array<int, string> $tags */
    private function diet(array $tags): ?string
    {
        $tags = array_map(fn ($t) => strtolower(str_replace(['_', ' '], '-', trim((string) $t))), $tags);

        return match (true) {
            (bool) array_intersect($tags, ['non-veg', 'nonveg', 'non-vegetarian']) => 'non_veg',
            in_array('egg', $tags, true) => 'egg',
            (bool) array_intersect($tags, ['veg', 'vegetarian', 'vegan']) => 'veg',
            default => null,
        };
    }

    /**
     * @param  iterable<int, Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public function cards(iterable $products): array
    {
        $cards = [];
        $best = app(Bestsellers::class)->ids();

        foreach ($products as $p) {
            $price = (int) $p->price_min;
            $compare = $p->compare_min ? (int) $p->compare_min : null;
            $first = $p->images->first();
            $inStock = (int) $p->stock_total > 0 || $p->untracked_count > 0;

            $cards[] = [
                'id' => $p->id,
                'title' => $p->title,
                'href' => '/products/'.$p->slug,
                'price' => $price,
                'compareAt' => $compare,
                'discount' => $compare && $compare > $price ? (int) round((1 - $price / $compare) * 100) : null,
                'image' => $first?->url,
                'imageAlt' => $first?->alt ?: $p->title,
                'secondImage' => $p->images->skip(1)->first()?->url,
                'inStock' => $inStock,
                'bestseller' => in_array($p->id, $best, true) || in_array('bestseller', array_map('strtolower', (array) $p->tags), true),
                'badge' => ! $inStock ? 'Sold out' : ($p->created_at?->gt(now()->subDays(14)) ? 'New' : null),
                'tag' => $p->product_type ?: $p->vendor,
                // Veg or non-veg, from the tags the merchant gives a dish (veg, vegetarian, non-veg, egg).
                'diet' => $this->diet((array) $p->tags),
                'excerpt' => filled($p->description) ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $p->description))), 180) : null,
                // A product with one variant can be added straight from the card.
                'variantId' => $p->variants->count() === 1 ? $p->variants->first()->id : null,
            ];
        }

        return $cards;
    }

    /**
     * The products most like the one being viewed, best match first: shared categories count most, then shared tags, then the
     * same type or vendor. A product with few matches is topped up with the newest products, so the row is never half empty.
     * Looks at the newest 200 other products, which keeps the cost the same for a store of any size.
     *
     * @return array<int, int>
     */
    private function relatedIds(int $id, int $limit): array
    {
        $current = $id ? Product::query()->with('categories:id')->find($id) : null;
        $categories = $current?->categories->pluck('id')->all() ?? [];
        $tags = array_map('strtolower', (array) ($current?->tags ?? []));

        $scored = Product::query()->where('status', 'active')->when($id, fn (Builder $q) => $q->whereKeyNot($id))
            ->with('categories:id')->latest('id')->limit(200)->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'score' => 3 * count(array_intersect($categories, $p->categories->pluck('id')->all()))
                    + 2 * count(array_intersect($tags, array_map('strtolower', (array) $p->tags)))
                    + ($current?->product_type && $p->product_type === $current->product_type ? 1 : 0)
                    + ($current?->vendor && $p->vendor === $current->vendor ? 1 : 0),
            ])
            ->sort(fn ($a, $b) => [$b['score'], $b['id']] <=> [$a['score'], $a['id']]);

        return $scored->pluck('id')->take($limit)->values()->all();
    }
}
