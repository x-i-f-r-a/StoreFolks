<?php

namespace App\Packages;

use App\Models\Package;
use App\Models\PackageVersion;
use App\Models\StorePackage;
use App\Models\StoreTheme;
use App\Support\Media;
use App\Models\Publisher;
use App\Platform\Apps\AppManifest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The one door through which packages enter the system. Validates the manifest, stores it as an
 * immutable version, and clears the read caches. First-party seeding and the developer portal
 * both come through here, so they cannot differ.
 *
 * A version has a life: in_review (submitted by a developer) -> published (approved) or rejected,
 * and published -> withdrawn. Only published versions are ever served to stores, and a published
 * version never changes.
 */
class PackageRegistry
{
    public const CACHE_KEYS = ['packages:themes'];

    /** What a developer (as opposed to the platform) may submit. Apps run code, so they stay first-party. */
    public const DEVELOPER_KINDS = ['theme', 'block'];

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array{source?: string, status?: string, default_install?: bool}  $options  status: published (default) or in_review
     *
     * @throws InvalidPackage
     */
    public function publish(Publisher $publisher, array $manifest, array $options = []): PackageVersion
    {
        $clean = match ($manifest['kind'] ?? null) {
            'theme' => ThemeManifest::validate($manifest),
            'app' => AppManifest::validate($manifest),
            'block' => BlockManifest::validate($manifest),
            default => throw new InvalidPackage(['kind must be "theme", "block" or "app".']),
        };

        // Themes are "publisher/name". An app's id is its own short name; the publisher is the one submitting it.
        [$owner, $slug] = str_contains($clean['id'], '/') ? explode('/', $clean['id']) : [$publisher->slug, $clean['id']];

        if ($owner !== $publisher->slug) {
            throw new InvalidPackage(["The id must start with \"{$publisher->slug}/\" for this publisher."]);
        }

        $status = $options['status'] ?? 'published';

        // Blocks that ship inside a theme become packages of their own, reviewed and published with it.
        foreach ($clean['kind'] === 'theme' ? ($clean['blocks'] ?? []) : [] as $block) {
            $this->publish($publisher, $block, ['status' => $status] + array_intersect_key($options, ['source' => 1]));
        }

        return DB::transaction(function () use ($publisher, $clean, $slug, $options, $status) {
            $package = Package::query()->firstOrNew(['publisher_id' => $publisher->id, 'kind' => $clean['kind'], 'slug' => $slug]);

            // A package that is already live stays live while a new version waits for review.
            $package->fill([
                'name' => $clean['name'],
                'category' => $clean['category'] ?? null,
                'description' => $clean['description'] ?? null,
                'source' => $options['source'] ?? $package->source ?? 'database',
                'status' => $package->exists && $package->status === 'published' ? 'published' : $status,
                'default_install' => $options['default_install'] ?? $package->default_install ?? (($clean['default'] ?? 'off') !== 'off'),
            ]);
            $package->save();

            $checksum = ThemeManifest::checksum($clean);
            $existing = $package->versions()->where('version', $clean['version'])->first();

            if ($existing) {
                if ($existing->checksum === $checksum) {
                    return $existing;
                }

                // Published versions never change, so caches and installed stores can trust them. A version that
                // is still waiting, or was sent back, can be corrected and sent again under the same number.
                if (! in_array($existing->status, ['in_review', 'rejected'], true)) {
                    throw new InvalidPackage(["Version {$clean['version']} is already published with different contents. Publish a new version number."]);
                }

                $existing->update(['manifest' => $clean, 'checksum' => $checksum, 'status' => $status, 'review_notes' => null]);

                return $existing;
            }

            $version = $package->versions()->create([
                'version' => $clean['version'],
                'manifest' => $clean,
                'checksum' => $checksum,
                'status' => $status,
            ]);

            if ($status === 'published') {
                $package->update(['latest_version' => $clean['version']]);
            }

            $this->flush();

            return $version;
        });
    }

    /**
     * A developer's submission: same checks as anything else, but it waits for the platform team.
     *
     * @param  array<string, mixed>  $manifest
     *
     * @throws InvalidPackage
     */
    public function submit(Publisher $publisher, array $manifest): PackageVersion
    {
        if (! $publisher->isActive()) {
            throw new InvalidPackage(['Your developer account is not active yet.']);
        }

        if (! in_array($manifest['kind'] ?? null, self::DEVELOPER_KINDS, true)) {
            throw new InvalidPackage(['kind must be "theme" or "block". Apps are built by the StoreFolks team.']);
        }

        return $this->publish($publisher, $manifest, ['status' => 'in_review']);
    }

    public function approve(PackageVersion $version): void
    {
        abort_unless($version->status === 'in_review', 422);

        DB::transaction(function () use ($version) {
            $version->update(['status' => 'published', 'review_notes' => null]);
            $version->package->update(['status' => 'published', 'latest_version' => $version->version]);

            foreach ($this->bundled($version) as $block) {
                $block->update(['status' => 'published', 'review_notes' => null]);
                $block->package->update(['status' => 'published', 'latest_version' => $block->version]);
            }
        });

        $this->flush();
    }

    public function reject(PackageVersion $version, string $notes): void
    {
        abort_unless($version->status === 'in_review', 422);

        $version->update(['status' => 'rejected', 'review_notes' => $notes]);

        foreach ($this->bundled($version) as $block) {
            $block->update(['status' => 'rejected', 'review_notes' => $notes]);
        }
    }

    /**
     * The block versions that were submitted inside this theme version and are still waiting.
     *
     * @return Collection<int, PackageVersion>
     */
    private function bundled(PackageVersion $theme): Collection
    {
        return collect($theme->manifest['kind'] === 'theme' ? ($theme->manifest['blocks'] ?? []) : [])->map(function (array $block) use ($theme) {
            [, $slug] = explode('/', $block['id']);

            return PackageVersion::query()->where('version', $block['version'])->where('status', 'in_review')
                ->whereHas('package', fn ($q) => $q->where(['kind' => 'block', 'slug' => $slug, 'publisher_id' => $theme->package->publisher_id]))->first();
        })->filter()->values();
    }

    /** The developer takes a version down. Stores that already use it keep it; nobody new can install it. */
    public function withdraw(PackageVersion $version): void
    {
        $version->update(['status' => 'withdrawn']);
        $latest = $version->package->latest();
        $version->package->update(['latest_version' => $latest?->version, 'status' => $latest ? 'published' : 'draft']);

        $this->flush();
    }

    /**
     * Remove a package a developer no longer wants, with its versions, the blocks that came with it and its stored
     * files. Refused while any store has it switched on, so nobody's live store changes underneath them.
     *
     * @throws InvalidPackage
     */
    public function delete(Package $package): void
    {
        $theme = $package->kind === 'theme';
        $prefix = $theme ? $package->publisher->slug.'/'.$package->slug.'/' : null;

        // Blocks that travelled inside this theme (their files live under the theme's folder).
        $blocks = $theme
            ? Package::query()->where(['publisher_id' => $package->publisher_id, 'kind' => 'block'])->with('versions')->get()
                ->filter(fn (Package $b) => $b->versions->contains(fn (PackageVersion $v) => str_starts_with((string) ($v->manifest['assets'] ?? ''), $prefix)))
            : collect();

        $all = $blocks->push($package);
        $inUse = StorePackage::query()->withoutGlobalScopes()->whereIn('package_id', $all->pluck('id'))->where('status', 'on')->count();

        if ($inUse > 0 || ($theme && StoreTheme::query()->withoutGlobalScopes()->where('theme_slug', $package->publisher->slug.'/'.$package->slug)->exists())) {
            throw new InvalidPackage(["{$package->name} is used by a store, so it cannot be deleted. Withdraw it instead: stores that have it keep it, and nobody new can add it."]);
        }

        DB::transaction(function () use ($all) {
            foreach ($all as $p) {
                StorePackage::query()->withoutGlobalScopes()->where('package_id', $p->id)->delete();
                $p->versions()->delete();
                $p->delete();
            }
        });

        if ($theme) {
            Media::disk()->deleteDirectory('package-assets/'.rtrim($prefix, '/'));
        }

        $this->flush();
    }

    public function flush(): void
    {
        foreach (self::CACHE_KEYS as $key) {
            Cache::forget($key);
        }

        CustomBlocks::forgetAll();
    }
}
