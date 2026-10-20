<?php

namespace App\Storefront\Demo;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Packages\ThemeSource;
use App\Services\ProductService;
use App\Storefront\MenuLinks;
use App\Storefront\ThemeCatalog;
use App\Support\CurrentStore;
use App\Support\Media;
use App\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sample products, categories and pictures so a merchant can see how a theme
 * looks with real content. Everything it creates is flagged is_demo, so
 * removing it never touches what the merchant added themselves.
 */
class DemoData
{
    public function __construct(private ProductService $products) {}

    public function installed(): bool
    {
        return Product::query()->where('is_demo', true)->exists() || Category::query()->where('is_demo', true)->exists();
    }

    /** The catalogue that matches the store's current theme, else what they said they sell. */
    public function catalogKey(Store $store): string
    {
        $slug = StoreTheme::query()->value('theme_slug');

        return ThemeSource::find((string) $slug)['category'] ?? ThemeCatalog::categoryFor($store->category);
    }

    /** Add sample data. Does nothing if it is already there. */
    public function install(Store $store, ?string $catalog = null): void
    {
        if ($this->installed()) {
            return;
        }

        app(CurrentStore::class)->set($store);

        $key = $catalog ?? $this->catalogKey($store);
        $data = DemoCatalog::for($key);
        $photos = public_path('demo-photos/'.(is_dir(public_path("demo-photos/$key")) ? $key : 'general'));
        $palette = $data['palette'];
        $colors = $data['colors'];
        $base = "stores/{$store->id}/demo";
        $i = 0;

        DB::transaction(function () use ($store, $data, $palette, $colors, $base, $photos, &$i) {
            foreach ($data['categories'] as $position => [$title, $blurb, $items]) {
                $categoryIds = [];
                $category = Category::create([
                    'title' => $title, 'slug' => Slug::unique(Category::class, $title), 'description' => $blurb,
                    'is_visible' => true, 'is_demo' => true,
                ]);
                $categoryIds[] = $category->id;

                foreach ($items as $n => [$name, $price, $compare, $kind, $options]) {
                    $color = $colors[$i % count($colors)];
                    $i++;

                    $product = $this->products->save(null, [
                        'title' => $name,
                        'description' => "{$name}. {$blurb} This is sample content, replace it with your own.",
                        'status' => 'active', 'vendor' => $store->name, 'product_type' => $title,
                        // The first product of each category carries the Bestseller badge, so a sample store shows it.
                        'tags' => $n === 0 ? [Str::lower($title), 'bestseller'] : [Str::lower($title)], 'gst_rate' => $data['gst'],
                        'options' => $options ? [['name' => array_key_first($options), 'values' => array_values($options)[0]]] : [],
                        'variants' => $this->variants($name, $price, $compare, $options),
                        'category_ids' => $categoryIds,
                    ]);
                    $product->forceFill(['is_demo' => true])->save();

                    // A real photo when the project ships one for this product (public/demo-photos), else drawn art.
                    $photo = "$photos/".Str::slug($name).'.webp';

                    if (is_file($photo)) {
                        $path = "$base/products/{$product->slug}.webp";
                        Media::disk()->put($path, (string) file_get_contents($photo));
                        $product->images()->create(['path' => $path, 'alt' => $name, 'position' => 1]);
                    } else {
                        foreach ([0, 1] as $shot) {
                            $path = "$base/products/{$product->slug}-".($shot + 1).'.svg';
                            Media::disk()->put($path, DemoArt::product($kind, [$palette[0], $palette[1], $color], $shot));
                            $product->images()->create(['path' => $path, 'alt' => $name, 'position' => $shot + 1]);
                        }
                    }

                    // The first product's picture doubles as the category tile.
                    if ($n === 0) {
                        $categoryPath = is_file($photo) ? "$base/categories/{$category->slug}.webp" : "$base/categories/{$category->slug}.svg";
                        Media::disk()->put($categoryPath, is_file($photo) ? (string) file_get_contents($photo) : DemoArt::product($kind, [$palette[0], $palette[1], $color]));
                        $category->update(['image_path' => $categoryPath]);
                    }
                }
            }

            $this->addMenuLinks();
        });
    }

    /** Remove everything the sample data added, and nothing else. */
    public function remove(Store $store): void
    {
        app(CurrentStore::class)->set($store);

        DB::transaction(function () use ($store) {
            foreach (Product::query()->where('is_demo', true)->get() as $product) {
                $this->products->delete($product);
            }

            $ids = [];
            foreach (Category::query()->where('is_demo', true)->get() as $category) {
                Media::delete($category->image_path);
                $ids[] = $category->id;
                $category->delete();
            }

            foreach (data_get($store->settings, 'demo.banners', []) as $path) {
                Media::delete($path);
            }

            $settings = $store->settings ?? [];
            unset($settings['demo']);
            $store->settings = $settings;
            $store->save();

            app(MenuLinks::class)->forget('category', $ids);
        });
    }

    /**
     * The picture a theme's placeholder ('hero', 'story') shows while the merchant has no photo of their own: the photo made
     * for the current theme's kind of store (public/demo-photos).
     */
    public static function placeholderUrl(?Store $store, string $key): ?string
    {
        if (! $store || ! preg_match('/^[a-z]+[0-9]{0,2}$/', $key)) {
            return null;
        }

        $kind = app(self::class)->catalogKey($store);

        // "product3" is the third product photo of the theme's kind of store, "extra2" the second lifestyle photo (a shop floor, a
        // flat lay, a market), so a gallery shows different pictures, not one repeated.
        if (preg_match('/^(product|extra)([0-9]{1,2})$/', $key, $m)) {
            foreach ([$kind, 'general'] as $folder) {
                $files = collect(glob(public_path("demo-photos/$folder/*.webp")) ?: [])->map(fn ($f) => basename($f))
                    ->reject(fn ($f) => in_array($f, ['hero.webp', 'story.webp'], true))
                    ->filter(fn ($f) => str_starts_with($f, 'extra') === ($m[1] === 'extra'))->sort()->values();

                if ($files->isNotEmpty()) {
                    return "/demo-photos/$folder/".$files[((int) $m[2] - 1) % $files->count()];
                }
            }

            return null;
        }

        foreach ([$kind, 'general'] as $folder) {
            if (is_file(public_path("demo-photos/$folder/$key.webp"))) {
                return "/demo-photos/$folder/$key.webp";
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<int, string>>|null  $options
     * @return array<int, array<string, mixed>>
     */
    private function variants(string $name, int $price, ?int $compare, ?array $options): array
    {
        $values = $options ? array_values($options)[0] : [null];

        return array_map(fn (?string $value, int $n) => [
            'option1' => $value, 'sku' => strtoupper(Str::substr(Str::slug($name), 0, 10)).'-'.($n + 1),
            'price' => $price * 100, 'compare_at_price' => $compare ? $compare * 100 : null,
            'inventory_quantity' => 25, 'track_inventory' => true,
        ], $values, array_keys($values));
    }

    /** Give a bare header menu the sample categories so navigation and mega menus show something. */
    private function addMenuLinks(): void
    {
        $theme = StoreTheme::query()->first();

        if (! $theme) {
            return;
        }

        $links = Category::query()->where('is_demo', true)->get()->map(fn (Category $c) => [
            'label' => $c->title, 'link' => ['kind' => 'category', 'id' => $c->id], 'children' => [],
        ])->all();

        foreach (['regions', 'draft_regions'] as $column) {
            $regions = $theme->{$column};

            if (is_array($regions) && count($regions['header']['props']['links'] ?? []) <= 1) {
                $regions['header']['props']['links'] = array_merge($regions['header']['props']['links'] ?? [], $links);
                $theme->{$column} = $regions;
            }
        }

        $theme->save();
    }
}
