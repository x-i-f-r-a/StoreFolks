<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A theme, block or app that can be installed. Not store-scoped: packages are shared by every store. */
class Package extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['default_install' => 'boolean'];
    }

    /** The globally unique id merchants and developers see, e.g. "storefolks/aurora". */
    public function uid(): string
    {
        return $this->publisher->slug.'/'.$this->slug;
    }

    /** @return BelongsTo<Publisher, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    /** @return HasMany<PackageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PackageVersion::class);
    }

    public function latest(): ?PackageVersion
    {
        return $this->versions()->where('status', 'published')->latest('id')->first();
    }
}
