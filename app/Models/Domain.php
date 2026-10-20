<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A custom domain a merchant connected. Deliberately not store-scoped: it is
 * looked up by hostname before any store is known.
 */
class Domain extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'pending', 'is_primary' => false];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
