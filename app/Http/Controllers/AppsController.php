<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Page;
use App\Models\StoreTheme;
use App\Packages\CustomBlocks;
use App\Packages\ThemeCards;
use App\Platform\Apps\AppGate;
use App\Platform\Apps\AppInstaller;
use App\Platform\Apps\AppRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's Apps page: what is installed, switch apps on and off, and each app's settings. */
class AppsController extends Controller
{
    public function __construct(private AppRegistry $apps, private AppGate $gate, private AppInstaller $installer) {}

    public function index(Request $request): Response
    {
        $store = $request->attributes->get('store');

        return Inertia::render('apps/index', [
            // The tab comes from the server so the page re-renders when it changes, not only on refresh.
            // The app whose settings the sidebar link asks to open straight away.
            'open' => collect($this->apps->all())->has((string) $request->query('settings')) ? (string) $request->query('settings') : null,
            'tab' => in_array($request->query('tab'), ['themes', 'blocks'], true) ? $request->query('tab') : 'apps',
            'themes' => ThemeCards::for($store),
            'currentTheme' => StoreTheme::query()->value('theme_slug'),
            'blocks' => $this->blockCards(),
            'apps' => collect($this->apps->all())->map(fn (array $a) => [
                'id' => $a['id'],
                'name' => $a['name'],
                'version' => $a['version'],
                'description' => $a['description'],
                'category' => $a['category'],
                'locked' => $a['default'] === 'locked',
                'enabled' => $this->gate->enabled($a['id'], $store->id),
                'permissions' => $a['permissions'],
                // {webhook_url} in a hint becomes this store's own address for payment notifications.
                'pages' => array_map(fn ($n) => ['title' => $n['title'], 'href' => $n['href']], $a['admin']['nav']),
                'settings' => array_map(fn ($f) => isset($f['hint']) ? ['hint' => str_replace('{webhook_url}', route('internal.payments.webhook', [str_replace('-', '_', $a['id']), $store->slug]), $f['hint'])] + $f : $f, $a['settings']),
                'values' => $this->installer->settingsForForm($store, $a['id']),
            ])->values()->all(),
        ]);
    }

    public function toggle(Request $request, string $app): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $manifest = $this->apps->find($app) ?? abort(404);
        $on = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        $on ? $this->installer->enable($store, $app) : $this->installer->disable($store, $app);

        return back()->toast($on ? "{$manifest['name']} is on." : "{$manifest['name']} is off.");
    }

    public function settings(Request $request, string $app): RedirectResponse
    {
        $store = $request->attributes->get('store');
        abort_unless($this->apps->find($app), 404);

        // Settings are plain values under keys the app declared; anything else is ignored by the installer, and nothing here can be an array or an object.
        $data = $request->validate(['settings' => ['present', 'array', 'max:50'], 'settings.*' => ['nullable', 'max:500', fn ($attribute, $value, $fail) => is_array($value) ? $fail('That setting must be a single value.') : null]]);
        $values = array_filter($data['settings'], fn ($v) => is_scalar($v) || $v === null);

        $this->installer->saveSettings($store, $app, $values);

        return back()->toast('Settings saved.');
    }

    /** @return array<int, array<string, mixed>> */
    private function blockCards(): array
    {
        $installed = CustomBlocks::installed();

        return Package::query()->where('kind', 'block')->where('status', 'published')
            ->whereHas('publisher', fn ($q) => $q->where('status', 'active'))->with('publisher')->orderBy('name')->get()
            ->map(fn (Package $p) => [
                'id' => $p->uid(),
                'name' => $p->name,
                'description' => $p->description,
                'category' => $p->category,
                'publisher' => $p->publisher->name,
                'version' => $p->latest_version,
                'variants' => count($p->latest()?->manifest['variants'] ?? []),
                'installed' => isset($installed[$p->uid()]),
            ])->all();
    }

    public function installBlock(Request $request, string $publisher, string $slug): RedirectResponse
    {
        $package = $this->block($publisher, $slug);
        CustomBlocks::install($request->attributes->get('store'), $package);

        return back()->toast("{$package->name} added. Find it under Add section in the editor.");
    }

    public function removeBlock(Request $request, string $publisher, string $slug): RedirectResponse
    {
        $package = $this->block($publisher, $slug);
        $uid = $package->uid();

        // Removing a block that pages still use would leave holes, so ask the merchant to take it off those pages first.
        $using = Page::query()->get()->filter(function (Page $page) use ($uid) {
            $needle = '"type":"'.str_replace('/', '\/', $uid).'"';
            $plain = '"type":"'.$uid.'"';
            $json = json_encode($page->draft).json_encode($page->publishedVersion?->schema);

            return str_contains($json, $needle) || str_contains($json, $plain);
        })->pluck('title');

        if ($using->isNotEmpty()) {
            return back()->toast("{$package->name} is still used on: ".$using->implode(', ').'. Remove it from those pages first.', 'error');
        }

        CustomBlocks::remove($request->attributes->get('store'), $package);

        return back()->toast("{$package->name} removed.");
    }

    private function block(string $publisher, string $slug): Package
    {
        return Package::query()->where(['kind' => 'block', 'slug' => $slug])->whereHas('publisher', fn ($q) => $q->where('slug', $publisher))->firstOrFail();
    }
}
