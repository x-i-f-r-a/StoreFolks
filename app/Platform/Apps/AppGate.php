<?php

namespace App\Platform\Apps;

use App\Models\StorePackage;
use App\Support\CurrentStore;

/**
 * "Is this app on for this store?" The single answer every entry point (listener, page, block) asks.
 *
 * A store with no record for an app gets the app's default: apps marked on or locked work from the
 * first request, with nothing to backfill when a new default app ships. A record only exists once a
 * merchant changes something. Locked apps ignore records and are always on.
 */
class AppGate
{
    /** @var array<string, bool> Answers for this request only. */
    private array $answers = [];

    /** Set by AppRegistry through the container; resolved lazily to avoid a circular dependency. */
    public function enabled(string $appId, ?int $storeId = null): bool
    {
        $storeId ??= app(CurrentStore::class)->id();

        if (! $storeId) {
            return false;
        }

        $key = "$storeId:$appId";

        return $this->answers[$key] ??= $this->decide($appId, $storeId);
    }

    public function forget(string $appId, int $storeId): void
    {
        unset($this->answers["$storeId:$appId"]);
    }

    private function decide(string $appId, int $storeId): bool
    {
        $manifest = app(AppRegistry::class)->find($appId);

        if (! $manifest) {
            return false;
        }

        if ($manifest['default'] === 'locked') {
            return true;
        }

        $record = StorePackage::query()->withoutGlobalScopes()
            ->where('store_id', $storeId)
            ->whereHas('package', fn ($q) => $q->where('kind', 'app')->where('slug', $appId))
            ->first();

        return $record ? $record->isOn() : $manifest['default'] === 'on';
    }
}
