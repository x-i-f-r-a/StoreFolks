<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Someone who publishes packages to the Store. The platform itself is the "storefolks" publisher. */
class Publisher extends Model
{
    public const FIRST_PARTY = 'storefolks';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['verified' => 'boolean'];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public static function firstParty(): self
    {
        return self::query()->firstOrCreate(['slug' => self::FIRST_PARTY], ['name' => 'StoreFolks', 'verified' => true]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Package, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }
}
