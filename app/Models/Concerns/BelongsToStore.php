<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes a model to the current store and stamps store_id on create, so one
 * store can never read or write another store's rows.
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $query) {
            if ($id = app(CurrentStore::class)->id()) {
                $query->where($query->getModel()->getTable().'.store_id', $id);
            }
        });

        static::creating(function ($model) {
            $model->store_id ??= app(CurrentStore::class)->id();
        });
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
