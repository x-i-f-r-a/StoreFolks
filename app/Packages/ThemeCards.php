<?php

namespace App\Packages;

use App\Models\Store;
use App\Storefront\ThemeCatalog;

/** Themes as the dashboard shows them: look, what applying one changes, who made it, and a preview picture. */
class ThemeCards
{
    /**
     * What applying the theme changes, with its own blocks named properly and the blocks it adds listed.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    private static function plan(Store $store, array $theme): array
    {
        $plan = ThemeCatalog::plan($store, $theme);
        $names = [];

        foreach ($theme['block_ids'] ?? [] as $id) {
            $names[$id] = CustomBlocks::publishedManifest($id)['name'] ?? $id;
        }

        // The home list falls back to the raw type for blocks the catalogue does not know; show their names.
        $plan['home'] = array_map(fn ($label) => $names[$label] ?? $label, $plan['home']);
        $plan['blocks'] = array_values($names);

        return $plan;
    }

    /** The theme's live demo store, when this platform has built one (storefolks:demo-stores). */
    public static function demoUrl(string $slug): ?string
    {
        $demo = Store::query()->where('slug', 'demo-'.$slug)->where('status', 'active')->first();

        return $demo ? (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$demo->domain() : null;
    }

    /** @return array<int, array<string, mixed>> Recommended themes first. */
    public static function for(Store $store): array
    {
        $recommended = array_column(ThemeSource::forCategory(ThemeCatalog::categoryFor($store->category)), 'slug');

        return collect(ThemeSource::all())
            ->map(fn (array $t) => [
                'slug' => $t['slug'], 'name' => $t['name'], 'description' => $t['description'],
                'category' => $t['category'], 'categoryLabel' => ThemeCatalog::CATEGORIES[$t['category']],
                'tokens' => $t['tokens'], 'layout' => $t['layout'], 'recommended' => in_array($t['slug'], $recommended, true),
                'plan' => self::plan($store, $t),
                'publisher' => $t['publisher'], 'version' => $t['version'],
                'demo' => self::demoUrl($t['slug']),
                'preview' => file_exists(public_path("theme-previews/{$t['slug']}.jpg")) ? "/theme-previews/{$t['slug']}.jpg" : null,
            ])
            ->sortBy(fn ($t) => $t['recommended'] ? 0 : 1)
            ->values()
            ->all();
    }
}
