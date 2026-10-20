<?php

namespace App\Http\Controllers;

use App\Models\PackageVersion;
use App\Models\Publisher;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** A small control room for the platform team: who signed up, which stores exist and whether they are live. */
class PlatformController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), ['merchants', 'stores', 'demos'], true) ? $request->query('tab') : 'overview';
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['active', 'suspended', 'setup'], true) ? $request->query('status') : null;
        $like = '%'.addcslashes($q, '%_\\').'%';

        $props = [
            'tab' => $tab,
            'filters' => ['q' => $q, 'status' => $status],
            'stats' => $this->stats(),
        ];

        if ($tab === 'overview') {
            $props['recent'] = User::query()->whereDoesntHave('stores', fn ($s) => $s->demo())->latest('id')->limit(8)->get(['id', 'name', 'email', 'created_at'])->map(fn (User $u) => [
                'name' => $u->name, 'email' => $u->email, 'date' => $u->created_at?->toIso8601String(),
                'store' => ($s = $u->stores()->real()->first(['name', 'slug', 'status', 'onboarded_at'])) ? ['name' => $s->name, 'slug' => $s->slug, 'status' => $s->status, 'setup' => $s->onboarded_at === null] : null,
            ])->all();
        }

        if ($tab === 'merchants') {
            $props['merchants'] = User::query()->whereDoesntHave('stores', fn ($s) => $s->demo())->with('stores:id,owner_id,name,slug,status,onboarded_at')
                ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                ->latest('id')->paginate(15)->withQueryString()->through(fn (User $u) => [
                    'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'verified' => $u->email_verified_at !== null, 'date' => $u->created_at?->toIso8601String(),
                    'disabled' => $u->disabled_at !== null, 'protected' => $u->isPlatformAdmin() || $u->is($request->user()),
                    'stores' => $u->stores->map(fn (Store $s) => ['id' => $s->id, 'name' => $s->name, 'slug' => $s->slug, 'status' => $s->status, 'setup' => $s->onboarded_at === null])->all(),
                ]);
        }

        if ($tab === 'stores') {
            $counts = fn (string $table) => DB::table($table)->selectRaw('store_id, count(*) as total')->groupBy('store_id')->pluck('total', 'store_id');
            $products = $counts('products');
            $orders = $counts('orders');

            $props['stores'] = Store::query()->real()->with('owner:id,name,email')
                ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('slug', 'like', $like)->orWhereHas('owner', fn ($o) => $o->where('email', 'like', $like)->orWhere('name', 'like', $like))))
                ->when($status === 'setup', fn ($b) => $b->whereNull('onboarded_at'))
                ->when(in_array($status, ['active', 'suspended'], true), fn ($b) => $b->where('status', $status)->whereNotNull('onboarded_at'))
                ->latest('id')->paginate(15)->withQueryString()->through(fn (Store $s) => [
                    'id' => $s->id, 'name' => $s->name, 'slug' => $s->slug, 'domain' => $s->domain(), 'status' => $s->status, 'setup' => $s->onboarded_at === null,
                    'owner' => $s->owner ? "{$s->owner->name} ({$s->owner->email})" : null,
                    'products' => (int) ($products[$s->id] ?? 0), 'orders' => (int) ($orders[$s->id] ?? 0), 'date' => $s->created_at?->toIso8601String(),
                ]);
        }

        if ($tab === 'demos') {
            $demos = Store::query()->demo()->orderBy('slug')->get();
            $themes = StoreTheme::query()->withoutGlobalScopes()->whereIn('store_id', $demos->pluck('id'))->pluck('theme_slug', 'store_id');
            $products = DB::table('products')->whereIn('store_id', $demos->pluck('id'))->selectRaw('store_id, count(*) as total')->groupBy('store_id')->pluck('total', 'store_id');
            $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

            $props['demos'] = $demos->map(fn (Store $s) => [
                'id' => $s->id, 'name' => $s->name, 'theme' => $themes[$s->id] ?? null, 'domain' => $s->domain(), 'url' => $scheme.'://'.$s->domain(),
                'status' => $s->status, 'products' => (int) ($products[$s->id] ?? 0), 'date' => $s->updated_at?->toIso8601String(),
            ])->all();
        }

        return Inertia::render('platform/index', $props);
    }

    /** Take a store offline or bring it back. Offline stores stop loading for shoppers; nothing is deleted. */
    public function storeStatus(Request $request, Store $store): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:active,suspended']])['status'];

        // Status is deliberately not mass-assignable, so a merchant can never set it; only this page does.
        $store->forceFill(['status' => $status])->save();

        return back()->toast($status === 'active' ? "{$store->name} is live again." : "{$store->name} is offline. Nothing was deleted.");
    }

    /**
     * Turn a merchant's account off or on. Off: they cannot sign in, anyone signed in is signed out on the next request, and their
     * live stores go offline. On: they can sign in again and the stores that went offline with them come back. Nothing is deleted.
     * The platform team's own accounts, and your own, cannot be turned off from here.
     */
    public function merchantStatus(Request $request, User $user): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:enabled,disabled']])['status'];

        if ($user->isPlatformAdmin() || $user->is($request->user())) {
            return back()->withErrors(['status' => 'That account cannot be turned off from here.']);
        }

        if ($status === 'disabled') {
            $user->forceFill(['disabled_at' => now()])->save();

            foreach ($user->stores()->where('status', 'active')->get() as $store) {
                $store->forceFill(['status' => 'suspended'])->save();
                $store->updateSettings(['suspended_with_owner' => true]);
            }

            // Sessions are stored in the database: ending them signs the merchant out at once, not at their next request.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->forceFill(['remember_token' => Str::random(60)])->save();

            return back()->toast("{$user->name} is turned off. They are signed out and their stores are offline. Nothing was deleted.");
        }

        $user->forceFill(['disabled_at' => null])->save();

        foreach ($user->stores()->get()->filter(fn (Store $s) => $s->setting('suspended_with_owner')) as $store) {
            $store->forceFill(['status' => 'active'])->save();
            $store->updateSettings(['suspended_with_owner' => false]);
        }

        return back()->toast("{$user->name} can sign in again and their stores are back online.");
    }

    /** @return array<string, int> */
    private function stats(): array
    {
        $week = now()->subDays(7);

        return [
            // Demo stores and their owner are counted on their own, never among the merchants.
            'accounts' => User::query()->whereDoesntHave('stores', fn ($s) => $s->demo())->count(),
            'newAccounts' => User::query()->whereDoesntHave('stores', fn ($s) => $s->demo())->where('created_at', '>=', $week)->count(),
            'stores' => Store::query()->real()->whereNotNull('onboarded_at')->count(),
            'activeStores' => Store::query()->real()->whereNotNull('onboarded_at')->where('status', 'active')->count(),
            'inSetup' => Store::query()->real()->whereNull('onboarded_at')->count(),
            'demoStores' => Store::query()->demo()->count(),
            'orders' => (int) DB::table('orders')->whereIn('store_id', Store::query()->real()->select('id'))->count(),
            'developersWaiting' => Publisher::query()->where('status', 'pending')->count(),
            'submissionsWaiting' => PackageVersion::query()->where('status', 'in_review')->count(),
        ];
    }
}
