<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\StorePackage;
use App\Support\CurrentStore;
use App\Support\Media;
use Illuminate\Support\Facades\Cache;

/**
 * Declarative blocks a store can use. A block is available when the store has it installed (or it is
 * a platform block that is on by default and the merchant has not removed it). The page stores only
 * the merchant's values; the block's definition is read from the package at the version the store
 * installed, so a later release never changes a page behind the merchant's back.
 *
 * Reads are cached per store and cleared on install, removal and publishing.
 */
class CustomBlocks
{
    /** The block type used in page JSON: "publisher/name". */
    public static function type(Package $package): string
    {
        return $package->uid();
    }

    /**
     * Blocks this store can use: type => manifest.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function installed(?int $storeId = null): array
    {
        $storeId ??= app(CurrentStore::class)->id();

        if (! $storeId) {
            return [];
        }

        return Cache::rememberForever(self::cacheKey($storeId), function () use ($storeId) {
            $records = StorePackage::query()->withoutGlobalScopes()->where('store_id', $storeId)->get()->keyBy('package_id');
            $out = [];

            // A store that already added a block keeps it even if the developer withdrew it; only new adds stop.
            $packages = Package::query()->where('kind', 'block')
                ->where(fn ($q) => $q->where('status', 'published')->orWhereIn('id', $records->keys()))
                ->whereHas('publisher', fn ($q) => $q->where('status', 'active'))->with('publisher')->get();

            foreach ($packages as $package) {
                $record = $records->get($package->id);
                $on = $record ? $record->isOn() : ($package->status === 'published' && $package->default_install);

                if (! $on) {
                    continue;
                }

                $version = $record?->version ?? $package->latest();

                if ($version instanceof PackageVersion) {
                    $out[self::type($package)] = $version->manifest;
                }
            }

            return $out;
        });
    }

    /**
     * What the storefront and the editor need to draw the blocks: the definition without publisher internals.
     *
     * @param  array<int, string>|null  $types  Only these, or all installed when null.
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(?array $types = null, ?int $storeId = null): array
    {
        $installed = self::installed($storeId);
        $installed = $types === null ? $installed : array_intersect_key($installed, array_flip($types));

        return array_map(fn (array $m) => [
            'type' => $m['id'],
            'label' => $m['name'],
            'description' => $m['description'],
            'category' => $m['category'],
            'fields' => $m['fields'],
            'defaults' => $m['defaults'],
            'data' => $m['data'] ?? [],
            'variants' => self::served($m),
        ], $installed);
    }

    /**
     * The layouts as the browser gets them: files point at their real address, and a layout's stylesheet is
     * cleaned and fenced to the layout (see CssScoper). Done once per version and kept.
     *
     * @param  array<string, mixed>  $m
     * @return array<string, array<string, mixed>>
     */
    private static function served(array $m): array
    {
        if (! array_filter($m['variants'], fn ($v) => isset($v['css']) || str_contains((string) json_encode($v['tree']), '@asset'))) {
            return $m['variants'];
        }

        return Cache::rememberForever('packages:served:'.$m['id'].'@'.$m['version'].':'.substr(md5((string) json_encode($m['variants'])), 0, 10), function () use ($m) {
            $base = self::assetBase($m['assets'] ?? null);
            $out = [];

            foreach ($m['variants'] as $name => $variant) {
                $scope = 'sfb-'.substr(md5($m['id'].'/'.$name), 0, 8);
                $css = isset($variant['css']) && $variant['css'] !== '' ? (new CssScoper)->scope($variant['css'], '.'.$scope) : '';

                $out[$name] = array_filter([
                    'label' => $variant['label'],
                    'tree' => self::withAssets($variant['tree'], $base),
                    'css' => $css !== '' ? self::resolveCss($css, $m['assets'] ?? null) : null,
                    'scope' => $css !== '' ? $scope : null,
                    'flush' => $variant['flush'] ?? null,
                ], fn ($v) => $v !== null);
            }

            return $out;
        });
    }

    /**
     * A scoped stylesheet with its @asset/ files pointing at real addresses. Fonts are served from our own address
     * (browsers refuse fonts from another origin without CORS headers); pictures come straight from the media disk or CDN.
     */
    public static function resolveCss(string $css, ?string $assets): string
    {
        if (! $assets) {
            return $css;
        }

        $css = (string) preg_replace('#url\(@asset/([^)]+\.(?:woff2?|ttf|otf)(?:\?[^)\#]*)?(?:\#[^)]*)?)\)#i', 'url(/theme-assets/'.$assets.'/$1)', $css);

        return str_replace('@asset/', self::assetBase($assets), $css);
    }

    /** Where a theme's pictures and fonts are served from: "publisher/theme/version" -> a folder on the media disk. */
    public static function assetBase(?string $assets): string
    {
        return $assets ? rtrim((string) Media::url('package-assets/'.$assets), '/').'/' : '';
    }

    /** @return mixed The tree with every @asset/ path turned into a real address. */
    private static function withAssets(mixed $node, string $base): mixed
    {
        if (is_string($node)) {
            return str_starts_with($node, '@asset/') ? $base.substr($node, 7) : $node;
        }

        return is_array($node) ? array_map(fn ($v) => self::withAssets($v, $base), $node) : $node;
    }

    /** Store data this block asks for ("products", "categories"), by block type. @return array<int, string> */
    public static function feeds(string $type, ?int $storeId = null): array
    {
        return self::installed($storeId)[$type]['data'] ?? [];
    }

    /** Layout names per installed block, for validating pages. @return array<string, array<int, string>> */
    public static function variants(?int $storeId = null): array
    {
        return array_map(fn (array $m) => array_keys($m['variants']), self::installed($storeId));
    }

    /** The latest published manifest of a block by "publisher/name", or null. */
    public static function publishedManifest(string $uid): ?array
    {
        return self::package($uid)?->latest()?->manifest;
    }

    public static function package(string $uid): ?Package
    {
        if (! preg_match('#^([a-z0-9-]+)/([a-z0-9-]+)$#', $uid, $m)) {
            return null;
        }

        return Package::query()->where(['kind' => 'block', 'slug' => $m[2], 'status' => 'published'])
            ->whereHas('publisher', fn ($q) => $q->where('slug', $m[1])->where('status', 'active'))->first();
    }

    public static function install(Store $store, Package $package): void
    {
        self::set($store, $package, 'on');
    }

    public static function remove(Store $store, Package $package): void
    {
        self::set($store, $package, 'off');
    }

    private static function set(Store $store, Package $package, string $status): void
    {
        $version = $package->latest();

        if ($package->kind !== 'block' || ! $version) {
            return;
        }

        $record = StorePackage::query()->withoutGlobalScopes()->firstOrNew(['store_id' => $store->id, 'package_id' => $package->id]);
        // Keep the version a store already uses; a new install gets the latest.
        $record->fill([
            'package_version_id' => $record->package_version_id ?? $version->id,
            'status' => $status,
            'installed_at' => $record->installed_at ?? now(),
        ])->save();

        Cache::forget(self::cacheKey($store->id));
    }

    public static function forgetAll(): void
    {
        foreach (Store::query()->pluck('id') as $id) {
            Cache::forget(self::cacheKey($id));
        }
    }

    private static function cacheKey(int $storeId): string
    {
        return "packages:blocks:store:$storeId";
    }

    public static function firstPartyPublisher(): Publisher
    {
        return Publisher::firstParty();
    }
}
