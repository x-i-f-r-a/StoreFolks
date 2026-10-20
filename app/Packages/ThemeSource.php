<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\StorePackage;
use App\Storefront\ThemeCatalog;
use Illuminate\Support\Facades\Cache;

/**
 * Where the rest of the platform gets its themes from: the installed packages, not code.
 * Returns the same array shape ThemeCatalog always did, so callers did not have to change.
 *
 * Reads are cached forever and cleared when a package is published. A published version never
 * changes, so the cache is only ever filled, never repaired. A shopper loading a storefront page
 * does not touch this at all: the theme was copied into the store when it was applied.
 */
class ThemeSource
{
    /**
     * @return array<string, array<string, mixed>> Themes keyed by slug. First-party themes use their short
     *                                             name ("aurora"); everyone else's use "publisher/name".
     */
    public static function all(): array
    {
        return Cache::rememberForever('packages:themes', function () {
            $themes = [];
            $packages = Package::query()->where('kind', 'theme')->where('status', 'published')
                ->whereHas('publisher', fn ($q) => $q->where('status', 'active'))
                ->with('publisher')->orderBy('id')->get();

            foreach ($packages as $package) {
                $version = $package->latest();

                if (! $version) {
                    continue;
                }

                $m = $version->manifest;
                $slug = $package->publisher->slug === Publisher::FIRST_PARTY ? $package->slug : $package->uid();
                $themes[$slug] = [
                    'slug' => $slug,
                    'name' => $m['name'],
                    'category' => $m['category'],
                    'description' => $m['description'] ?? '',
                    'tokens' => $m['tokens'],
                    'layout' => $m['layout'],
                    'page_layouts' => $m['page_layouts'] ?? [],
                    'home_template' => $m['home_template'],
                    'block_ids' => array_values(array_unique([...array_column($m['blocks'] ?? [], 'id'), ...($m['requires'] ?? [])])),
                    'package_id' => $package->id,
                    'uid' => $package->uid(),
                    'css' => ! empty($m['css']),
                    'version' => $m['version'],
                    'publisher' => $package->publisher->name,
                ];
            }

            return $themes;
        });
    }

    /** @return array<string, mixed>|null */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function forCategory(string $category): array
    {
        return array_values(array_filter(self::all(), fn ($t) => $t['category'] === $category && ! str_contains($t['slug'], '/')));
    }

    /** Remember which theme version a store has, so updates can be offered without overwriting its edits. */
    public static function recordInstall(Store $store, string $slug): void
    {
        $theme = self::find($slug);
        $package = $theme ? Package::query()->find($theme['package_id']) : null;
        $version = $package?->latest();

        if (! $package || ! $version) {
            return;
        }

        // One theme is active at a time; earlier ones stay on record as off.
        StorePackage::query()->withoutGlobalScopes()->where('store_id', $store->id)
            ->whereHas('package', fn ($q) => $q->where('kind', 'theme'))->update(['status' => 'off']);

        StorePackage::query()->withoutGlobalScopes()->updateOrCreate(
            ['store_id' => $store->id, 'package_id' => $package->id],
            ['package_version_id' => $version->id, 'status' => 'on', 'installed_at' => now()],
        );
    }

    /** The categories' recommended theme for a new store. */
    public static function recommended(?string $onboardingCategory): array
    {
        return self::forCategory(ThemeCatalog::categoryFor($onboardingCategory))[0];
    }
}
