<?php

namespace App\Storefront;

use App\Models\OrderItem;
use App\Models\Product;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Cache;

/**
 * Which products earn the Bestseller badge: the store's top sellers over the last 90 days (paid or not, never cancelled orders),
 * as long as a product sold at least {MIN_UNITS}. A merchant can also give any product the tag "bestseller" to force it.
 * Worked out once per store every half hour, so listing pages stay quick.
 */
class Bestsellers
{
    public const DAYS = 90;

    public const MIN_UNITS = 3;

    public const MAX = 12;

    /** @var array<int, array<int, int>> */
    private array $memo = [];

    /** @return array<int, int> Product ids, best first. */
    public function ids(): array
    {
        $store = app(CurrentStore::class)->id();

        if (! $store) {
            return [];
        }

        return $this->memo[$store] ??= Cache::remember("bestsellers:$store", now()->addMinutes(30), fn () => $this->compute());
    }

    /** @return array<int, int> */
    private function compute(): array
    {
        $active = Product::query()->where('status', 'active')->count();

        if ($active === 0) {
            return [];
        }

        // About one product in five, never more than MAX, so the badge stays meaningful.
        $limit = max(1, min(self::MAX, (int) ceil($active / 5)));

        return OrderItem::query()
            ->whereNotNull('product_id')
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled')->where('placed_at', '>=', now()->subDays(self::DAYS)))
            ->selectRaw('product_id, SUM(quantity) as units')
            ->groupBy('product_id')
            ->having('units', '>=', self::MIN_UNITS)
            ->orderByDesc('units')
            ->limit($limit)
            ->pluck('product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
