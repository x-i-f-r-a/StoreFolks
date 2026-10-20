<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\Publisher;
use App\Models\Store;
use App\Storefront\ThemeCatalog;

/**
 * Publishes the platform's own themes as packages, from the definitions in ThemeCatalog.
 * Safe to run any time (`php artisan packages:sync`): a theme whose design changed gets a new
 * patch version, an unchanged one is left alone. Existing stores keep the version they installed.
 */
class FirstPartyThemes
{
    public function __construct(private PackageRegistry $registry) {}

    /** @return array<int, string> Ids that got a new version. */
    public function sync(): array
    {
        $publisher = Publisher::firstParty();
        $changed = [];
        // Themes are written with the placeholder where the store's name goes.
        $sample = Store::make(['name' => ThemeManifest::PLACEHOLDER]);

        foreach (ThemeCatalog::all() as $slug => $theme) {
            $manifest = [
                'id' => Publisher::FIRST_PARTY.'/'.$slug,
                'kind' => 'theme',
                'name' => $theme['name'],
                'version' => '1.0.0',
                'core' => '>=1.0',
                'category' => $theme['category'],
                'description' => $theme['description'],
                'tokens' => $theme['tokens'],
                'layout' => $theme['layout'],
                'page_layouts' => ThemeCatalog::pageLayouts($slug),
                'home_template' => ThemeCatalog::home($sample, $theme),
            ];

            $package = Package::query()->where(['publisher_id' => $publisher->id, 'kind' => 'theme', 'slug' => $slug])->first();
            $latest = $package?->versions()->latest('id')->first();

            if ($latest) {
                $clean = ThemeManifest::validate(['version' => $latest->version] + $manifest);

                if (ThemeManifest::checksum($clean) === $latest->checksum) {
                    continue;
                }

                $manifest['version'] = self::bump($latest->version);
            }

            $this->registry->publish($publisher, $manifest, ['source' => 'bundled']);
            $changed[] = $manifest['id'].'@'.$manifest['version'];
        }

        return $changed;
    }

    private static function bump(string $version): string
    {
        [$major, $minor, $patch] = array_map('intval', explode('.', $version));

        return "$major.$minor.".($patch + 1);
    }
}
