<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Platform\Apps\Extensions;
use App\Storefront\ContextBuilder;
use App\Storefront\PagePresenter;
use App\Storefront\SectionDataLoader;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CatalogController extends StorefrontBase
{
    public function __construct(PagePresenter $presenter, StorefrontProvisioner $provisioner, private ContextBuilder $context)
    {
        parent::__construct($presenter, $provisioner);
    }

    private const PER_PAGE = 24;

    private const SORTS = ['newest', 'price_asc', 'price_desc', 'title'];

    public function product(Request $request, string $slug): Response
    {
        $product = Product::query()
            ->where('slug', $slug)->where('status', 'active')
            ->with(['variants', 'images', 'categories:id,title,slug'])
            ->first();

        if (! $product) {
            return $this->notFound($request);
        }

        $description = $product->seo_description ?: Str::limit(trim(strip_tags((string) $product->description)), 160, '');

        return $this->renderType($request, 'product', [
            'product' => $this->context->product($product, $this->store($request)),
        ], [
            'title' => $product->seo_title ?: $product->title.' - '.$this->store($request)->name,
            'description' => $description ?: null,
        ]);
    }

    public function category(Request $request, string $slug, SectionDataLoader $loader): Response
    {
        $category = Category::query()->where('slug', $slug)->where('is_visible', true)->first();

        if (! $category) {
            return $this->notFound($request);
        }

        return $this->renderType($request, 'category', $this->listing($request, $loader, $category->title, $category->description, $category->image_url, $category), [
            'title' => ($category->seo_title ?: $category->title).' - '.$this->store($request)->name,
            'description' => $category->seo_description ?: ($category->description ? Str::limit($category->description, 160, '') : null),
        ]);
    }

    public function search(Request $request, SectionDataLoader $loader): Response
    {
        $q = Str::limit(trim((string) $request->query('q', '')), 80, '');

        return $this->renderType($request, 'category', $this->listing($request, $loader, $q === '' ? 'Search' : "Results for \"{$q}\"", null, null, null, $q), [
            'title' => 'Search - '.$this->store($request)->name,
            'noindex' => true,
        ]);
    }

    /**
     * The pick-one filters this page offers: the store's own discount filter, then any an app added.
     *
     * @return array<int, array{key: string, label: string, options: array<string, string>, apply: \Closure}>
     */
    private function choices(Store $store, ?Category $category = null, ?string $q = null): array
    {
        $discount = [
            'key' => 'discount', 'label' => 'Discount',
            'options' => ['10' => '10% or more', '20' => '20% or more', '30' => '30% or more', '40' => '40% or more', '50' => '50% or more'],
            // A product matches when any variant is marked down by at least that share of its was-price.
            'apply' => fn ($query, string $percent) => $query->whereHas('variants', fn ($v) => $v->whereColumn('compare_at_price', '>', 'price')->whereRaw('(compare_at_price - price) * 100 >= ? * compare_at_price', [(int) $percent])),
        ];

        return [$discount, ...$this->optionChoices($category, $q), ...app(Extensions::class)->catalogFilters($store->id)];
    }

    /**
     * Size and colour filters, built from what the products on this page really offer: a product's options named Size, or Colour or
     * Color, and the variants that carry each value. A filter appears only when at least one such value exists.
     *
     * shortcut: reads the first 1,000 products of the page's scope into memory; move to an indexed option table past that.
     *
     * @return array<int, array{key: string, label: string, options: array<string, string>, apply: \Closure}>
     */
    private function optionChoices(?Category $category, ?string $q = null): array
    {
        $products = Product::query()->where('status', 'active')
            ->when($category, fn ($qb) => $qb->whereHas('categories', fn ($c) => $c->whereKey($category->id)))
            // On a search page, only what the matching products offer.
            ->when($q !== null && $q !== '', fn ($qb) => $qb->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('vendor', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->limit(1000)->get(['id', 'options']);

        // option name (lower case) => column index per product, and the values seen
        $positions = [];
        $values = ['size' => [], 'color' => []];

        foreach ($products as $product) {
            foreach ((array) $product->options as $i => $option) {
                $key = match (strtolower(trim((string) ($option['name'] ?? '')))) {
                    'size' => 'size', 'colour', 'color' => 'color', default => null,
                };

                if ($key && $i < 3) {
                    $positions[$product->id][$key] = $i + 1;
                    $values[$key] = array_merge($values[$key], array_map('strval', (array) ($option['values'] ?? [])));
                }
            }
        }

        $choices = [];

        foreach (['size' => 'Size', 'color' => 'Colour'] as $key => $label) {
            $unique = array_values(array_unique(array_filter(array_map('trim', $values[$key]), fn ($v) => $v !== '')));

            if ($unique === []) {
                continue;
            }

            natcasesort($unique);
            $choices[] = [
                'key' => $key, 'label' => $label, 'options' => array_combine($unique, $unique),
                'apply' => function ($query, string $value) use ($positions, $key) {
                    $ids = [];

                    foreach (ProductVariant::query()->whereIn('product_id', array_keys($positions))->get(['product_id', 'option1', 'option2', 'option3']) as $variant) {
                        $column = $positions[$variant->product_id][$key] ?? null;

                        if ($column && (string) $variant->{"option$column"} === $value) {
                            $ids[$variant->product_id] = true;
                        }
                    }

                    $query->whereIn('products.id', array_keys($ids));
                },
            ];
        }

        return $choices;
    }

    /**
     * @return array<string, mixed>
     */
    private function listing(Request $request, SectionDataLoader $loader, string $title, ?string $description, ?string $image, ?Category $category, ?string $q = null): array
    {
        $choices = $this->choices($this->store($request), $category, $q);
        $input = $request->validate([
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'stock' => ['nullable', Rule::in(['in'])],
            'min' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ] + collect($choices)->mapWithKeys(fn ($c) => [$c['key'] => ['nullable', Rule::in(array_keys($c['options']))]])->all());
        $sort = $input['sort'] ?? 'newest';
        $inStock = ($input['stock'] ?? null) === 'in';
        $min = isset($input['min']) ? (int) $input['min'] : null;
        $max = isset($input['max']) ? (int) $input['max'] : null;

        $query = $loader->cardQuery()
            ->when($category, fn ($qb) => $qb->whereHas('categories', fn ($c) => $c->whereKey($category->id)))
            ->when($q !== null, fn ($qb) => $q === '' ? $qb->whereRaw('1 = 0') : $qb->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('vendor', 'like', '%'.addcslashes($q, '%_\\').'%')));

        // Filters in rupees on the page, paise in the database. A product matches when any of its variants does.
        $query
            ->when($inStock, fn ($qb) => $qb->whereHas('variants', fn ($v) => $v->where(fn ($w) => $w->where('track_inventory', false)->orWhere('allow_backorder', true)->orWhere('inventory_quantity', '>', 0))))
            ->when($min !== null, fn ($qb) => $qb->whereHas('variants', fn ($v) => $v->where('price', '>=', $min * 100)))
            ->when($max !== null, fn ($qb) => $qb->whereHas('variants', fn ($v) => $v->where('price', '<=', $max * 100)));

        // Choices a shopper picks from a short list (discount, rating...). An unknown value was already refused above.
        foreach ($choices as $choice) {
            if (isset($input[$choice['key']])) {
                ($choice['apply'])($query, (string) $input[$choice['key']]);
            }
        }

        match ($sort) {
            'price_asc' => $query->orderBy('price_min')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price_min')->orderBy('id'),
            'title' => $query->orderBy('title'),
            default => $query->latest('id'),
        };

        $page = $query->paginate(self::PER_PAGE)->withQueryString();

        return [
            'listing' => [
                'title' => $title,
                'description' => $description,
                'image' => $image,
                'products' => $loader->cards($page->items()),
                'total' => $page->total(),
                'page' => $page->currentPage(),
                'lastPage' => $page->lastPage(),
                'sort' => $sort,
                'filters' => ['stock' => $inStock ? 'in' : null, 'min' => $min, 'max' => $max],
                'choices' => array_map(fn ($c) => [
                    'key' => $c['key'], 'label' => $c['label'], 'value' => isset($input[$c['key']]) ? (string) $input[$c['key']] : null,
                    'options' => array_map(fn ($value, $label) => ['value' => (string) $value, 'label' => $label], array_keys($c['options']), $c['options']),
                ], $choices),
                'q' => $q,
                'path' => '/'.$request->path(),
            ],
        ];
    }
}
