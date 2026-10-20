<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\Publisher;

/**
 * Publishes the declarative blocks that ship with the platform (app/Packages/Bundled/blocks/*.json).
 * The version inside each file is the release number: change a block and bump its version.
 */
class FirstPartyBlocks
{
    public function __construct(private PackageRegistry $registry) {}

    /** @return array<int, string> Ids that got a new version. */
    public function sync(): array
    {
        $publisher = Publisher::firstParty();
        $changed = [];

        foreach (glob(app_path('Packages/Bundled/blocks/*.json')) ?: [] as $file) {
            $manifest = json_decode((string) file_get_contents($file), true);

            if (! is_array($manifest)) {
                report(new InvalidPackage(["$file is not valid JSON."]));

                continue;
            }

            $clean = BlockManifest::validate($manifest);
            [, $slug] = explode('/', $clean['id']);
            $package = Package::query()->where(['publisher_id' => $publisher->id, 'kind' => 'block', 'slug' => $slug])->first();
            $latest = $package?->versions()->where('version', $clean['version'])->first();

            if ($latest && $latest->checksum === ThemeManifest::checksum($clean)) {
                continue;
            }

            $this->registry->publish($publisher, $manifest, ['source' => 'bundled', 'default_install' => true]);
            $changed[] = $clean['id'].'@'.$clean['version'];
        }

        return $changed;
    }
}
