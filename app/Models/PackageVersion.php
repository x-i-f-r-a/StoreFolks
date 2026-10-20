<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One release of a package. Immutable once published. */
class PackageVersion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['manifest' => 'array'];
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
