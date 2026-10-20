<?php

namespace App\Platform\Apps;

use App\Packages\InvalidPackage;

/**
 * Finds the apps that ship with the platform (app/Apps/<Name>/app.json), validates their manifests
 * and lets each one register itself. Knows nothing about any particular app.
 */
class AppRegistry
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $manifests = null;

    public function __construct(private AppGate $gate, private Extensions $extensions) {}

    /** @return array<string, array<string, mixed>> Manifests keyed by app id. */
    public function all(): array
    {
        if ($this->manifests === null) {
            $this->manifests = [];

            foreach (glob(app_path('Apps/*/app.json')) ?: [] as $file) {
                $raw = json_decode((string) file_get_contents($file), true);

                if (! is_array($raw)) {
                    report(new InvalidPackage(["$file is not valid JSON."]));

                    continue;
                }

                try {
                    $manifest = AppManifest::validate($raw);
                    $this->manifests[$manifest['id']] = $manifest;
                } catch (InvalidPackage $e) {
                    // One broken manifest must not take the other apps, or the platform, down.
                    report($e);
                }
            }

            ksort($this->manifests);
        }

        return $this->manifests;
    }

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array
    {
        return $this->all()[$id] ?? null;
    }

    /**
     * Sections the apps contribute: type => layouts. All apps, whether or not a store has them on.
     *
     * @return array<string, array<int, string>>
     */
    public function blocks(): array
    {
        $out = [];

        foreach ($this->all() as $manifest) {
            foreach ($manifest['blocks'] ?? [] as $type => $variants) {
                $out[$type] = array_values($variants);
            }
        }

        return $out;
    }

    /**
     * Section types contributed by apps that are off for this store.
     *
     * @return array<int, string>
     */
    public function hiddenBlocks(int $storeId): array
    {
        $hidden = [];

        foreach ($this->all() as $manifest) {
            if (($manifest['blocks'] ?? []) && ! $this->gate->enabled($manifest['id'], $storeId)) {
                array_push($hidden, ...array_keys($manifest['blocks']));
            }
        }

        return $hidden;
    }

    /**
     * Sidebar entries apps ask for, for the apps that are on.
     *
     * @return array<int, array{group: string, title: string, href: string, app: string}>
     */
    public function navFor(int $storeId): array
    {
        $items = [];

        foreach ($this->all() as $manifest) {
            if (! $this->gate->enabled($manifest['id'], $storeId)) {
                continue;
            }

            foreach ($manifest['admin']['nav'] as $item) {
                $items[] = ['group' => $item['group'] ?? 'Apps', 'title' => $item['title'], 'href' => $item['href'], 'app' => $manifest['id']];
            }
        }

        foreach ($this->extensions->navFor($storeId) as $n) {
            $items[] = ['group' => 'Apps', 'title' => $n['title'], 'href' => $n['href'], 'app' => $n['app']];
        }

        return $items;
    }

    /**
     * The apps this store has switched on (not the essential, always-on ones), each with where to open it: its own page when it
     * has one, otherwise its settings. For the sidebar's Apps list.
     *
     * @return array<int, array{id: string, name: string, href: string, items: array<int, array{title: string, href: string}>}>
     */
    public function installedFor(int $storeId): array
    {
        $out = [];
        $code = collect($this->extensions->navFor($storeId))->groupBy('app');

        foreach ($this->all() as $manifest) {
            if ($manifest['default'] === 'locked' || ! $this->gate->enabled($manifest['id'], $storeId)) {
                continue;
            }

            // The app's pages (from app.json and from code), then its settings. An app with one link is a plain link in the sidebar.
            $items = collect($manifest['admin']['nav'])->map(fn ($n) => ['title' => $n['title'], 'href' => $n['href']])
                ->concat(($code[$manifest['id']] ?? collect())->map(fn ($n) => ['title' => $n['title'], 'href' => $n['href']]))
                ->when($manifest['settings'] !== [], fn ($c) => $c->push(['title' => 'Settings', 'href' => '/apps?settings='.$manifest['id']]))
                ->unique('href')->values()->all();

            $out[] = ['id' => $manifest['id'], 'name' => $manifest['name'], 'href' => $items[0]['href'] ?? '/apps', 'items' => $items];
        }

        return $out;
    }

    /** Let every app plug itself in. Called once at boot. */
    public function boot(): void
    {
        foreach ($this->all() as $manifest) {
            $entry = $manifest['entry'];

            if (! class_exists($entry) || ! is_subclass_of($entry, AppEntry::class)) {
                report(new InvalidPackage(["App {$manifest['id']}: entry class $entry is missing or does not implement AppEntry."]));

                continue;
            }

            $context = new AppContext($manifest, $this->gate, $this->extensions);
            app($entry)->register($context);

            foreach ($context->afterBoot as $run) {
                $run();
            }
        }
    }
}
