<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['draft' => 'array'];
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class)->latest('id');
    }

    /** @return BelongsTo<PageVersion, $this> */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(PageVersion::class, 'published_version_id');
    }

    /**
     * Snapshot a schema as a new version and make it the live one.
     *
     * @param  array<string, mixed>  $schema
     */
    public function publish(array $schema, ?int $userId = null, ?string $label = null): PageVersion
    {
        $version = $this->versions()->create(['schema' => $schema, 'user_id' => $userId, 'label' => $label]);

        $this->update(['draft' => $schema, 'published_version_id' => $version->id]);

        // Keep the most recent 30 versions, never the live one.
        $stale = $this->versions()->where('id', '!=', $version->id)->skip(30)->take(PHP_INT_MAX)->pluck('id');
        PageVersion::query()->whereIn('id', $stale)->where('id', '!=', $this->published_version_id)->delete();

        return $version;
    }
}
