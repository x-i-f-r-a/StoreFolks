<?php

namespace App\Platform\Apps;

use App\Models\Package;
use App\Models\Publisher;
use App\Packages\PackageRegistry;
use App\Packages\ThemeManifest;

/** Publishes the apps that ship with the platform as packages, so installs, versions and the Store see them. */
class FirstPartyApps
{
    public function __construct(private AppRegistry $apps, private PackageRegistry $registry) {}

    /** @return array<int, string> Ids that got a new version. */
    public function sync(): array
    {
        $publisher = Publisher::firstParty();
        $changed = [];

        foreach ($this->apps->all() as $id => $manifest) {
            $package = Package::query()->where(['publisher_id' => $publisher->id, 'kind' => 'app', 'slug' => $id])->first();
            $latest = $package?->versions()->latest('id')->first();

            // The version in app.json is the release number; a changed manifest must come with a new one.
            if ($latest && $latest->version === $manifest['version'] && $latest->checksum === ThemeManifest::checksum($manifest)) {
                continue;
            }

            $this->registry->publish($publisher, $manifest, ['source' => 'bundled']);
            $changed[] = "$id@{$manifest['version']}";
        }

        return $changed;
    }
}
