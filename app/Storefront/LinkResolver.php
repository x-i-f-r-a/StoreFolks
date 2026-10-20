<?php

namespace App\Storefront;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Storefront\Demo\DemoData;
use App\Support\CurrentStore;
use App\Support\Media;

/**
 * Turns the references stored in a page into real values at render time:
 *  - {kind, id/slug/value}  becomes  {..., href}
 *  - {path}                 becomes  {..., url}   (only for this store's own uploads)
 * Storing references means renaming a product or moving media to R2 never breaks a page.
 */
class LinkResolver
{
    /** @var array<string, array<int|string, string>> */
    private array $cache = [];

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public function resolve(array $props): array
    {
        foreach ($props as $key => $value) {
            if (! is_array($value)) {
                continue;
            }

            if (isset($value['kind']) && is_string($value['kind'])) {
                $props[$key] = ['href' => $this->href($value)] + $value;

                continue;
            }

            if (isset($value['path']) && is_string($value['path'])) {
                $props[$key] = ['url' => $this->mediaUrl($value['path'])] + $value;

                continue;
            }

            if (isset($value['placeholder']) && is_string($value['placeholder'])) {
                // Worked out once per page: a theme's banners all come from the same folder.
                $url = $this->cache['placeholder'][$value['placeholder']] ??= (string) DemoData::placeholderUrl(app(CurrentStore::class)->get(), $value['placeholder']);
                $props[$key] = $url ? ['url' => $url] + $value : $value;

                continue;
            }

            $props[$key] = $this->resolve($value);
        }

        return $props;
    }

    /**
     * Menu entries whose target no longer exists (a deleted category, an unpublished page) or that were
     * never finished would be dead links on the live store, so they are left out. A parent that only
     * opens a dropdown is kept as long as something is left inside it.
     *
     * @param  array<int, mixed>  $items  Resolved menu entries: {label, link: {href}, children?: [...]}
     * @return array<int, mixed>
     */
    public function pruneMenu(array $items): array
    {
        $kept = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (isset($item['children']) && is_array($item['children'])) {
                $item['children'] = $this->pruneMenu($item['children']);
            }

            $dead = ($item['link']['href'] ?? '#') === '#';

            if ($dead && empty($item['children'])) {
                continue;
            }

            $kept[] = $item;
        }

        return $kept;
    }

    /** @param array<string, mixed> $link */
    public function href(array $link): string
    {
        $value = $link['value'] ?? null;

        return match ($link['kind']) {
            'home' => '/',
            'category' => ($slug = $this->slug(Category::class, $link['id'] ?? null)) ? "/categories/$slug" : '#',
            'product' => ($slug = $this->slug(Product::class, $link['id'] ?? null)) ? "/products/$slug" : '#',
            'page' => is_string($link['slug'] ?? null) && ($this->pageExists($link['slug'])) ? '/pages/'.$link['slug'] : '#',
            // A page every store has (cart, login, wishlist...): only keys from the fixed list resolve, to that store's own address.
            'route' => is_string($value) ? (SystemPages::path(app(CurrentStore::class)->get(), $value) ?? '#') : '#',
            'url' => is_string($value) && preg_match('#^https?://#i', $value) && filter_var($value, FILTER_VALIDATE_URL) ? $value : '#',
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$value : '#',
            'phone' => ($d = $this->indianNumber($value)) ? 'tel:+91'.$d : '#',
            'whatsapp' => ($d = $this->indianNumber($value)) ? 'https://wa.me/91'.$d : '#',
            default => '#',
        };
    }

    private function mediaUrl(string $path): ?string
    {
        $storeId = app(CurrentStore::class)->id();

        // A store may only reference its own uploads.
        if (! $storeId || ! str_starts_with($path, "stores/$storeId/") || str_contains($path, '..')) {
            return null;
        }

        return Media::url($path);
    }

    /** @param class-string $model */
    private function slug(string $model, mixed $id): ?string
    {
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return null;
        }

        return $this->cache[$model][(int) $id] ??= (string) $model::query()->whereKey((int) $id)->value('slug');
    }

    private function pageExists(string $slug): bool
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) && Page::query()->where('slug', $slug)->whereNotNull('published_version_id')->exists();
    }

    private function indianNumber(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        $digits = strlen($digits) === 12 && str_starts_with($digits, '91') ? substr($digits, 2) : $digits;

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }
}
