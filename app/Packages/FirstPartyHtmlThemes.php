<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\Publisher;

/**
 * Publishes the themes that ship with the platform as HTML and CSS projects (app/Packages/Bundled/html-themes/*).
 * The version in each theme.json is the release number: change a theme and bump its version.
 */
class FirstPartyHtmlThemes
{
    public function __construct(private PackageRegistry $registry, private HtmlThemeBuilder $builder) {}

    /** @return array<int, string> Ids that got a new version. */
    public function sync(): array
    {
        $publisher = Publisher::firstParty();
        $changed = [];

        foreach (glob(app_path('Packages/Bundled/html-themes/*/theme.json')) ?: [] as $file) {
            $dir = dirname($file);
            $manifest = $this->builder->build($dir);
            $clean = ThemeManifest::validate($manifest);
            [, $slug] = explode('/', $clean['id']);

            $package = Package::query()->where(['publisher_id' => $publisher->id, 'kind' => 'theme', 'slug' => $slug])->first();
            $latest = $package?->versions()->where('version', $clean['version'])->first();

            if ($latest && $latest->checksum === ThemeManifest::checksum($clean)) {
                continue;
            }

            $this->builder->publishAssets($dir, $clean['id'], $clean['version']);
            $this->registry->publish($publisher, $manifest, ['source' => 'html']);
            $changed[] = $clean['id'].'@'.$clean['version'];
        }

        return $changed;
    }
}
