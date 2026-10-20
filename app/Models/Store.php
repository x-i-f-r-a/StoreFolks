<?php

namespace App\Models;

use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $name
 * @property string $slug
 * @property string $status
 * @property string $currency
 * @property string $timezone
 * @property string|null $selling_stage
 * @property string|null $category
 * @property string|null $revenue_band
 * @property string|null $phone
 * @property string|null $legal_name
 * @property string|null $gstin
 * @property string|null $address_line
 * @property string|null $city
 * @property string|null $state
 * @property string|null $pincode
 * @property Carbon|null $onboarded_at
 */
#[Fillable([
    'name', 'slug', 'selling_stage', 'category', 'revenue_band',
    'phone', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode',
])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['onboarded_at' => 'datetime', 'settings' => 'array'];
    }

    /**
     * Read a store setting, falling back to config('storefolks.default_settings').
     */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, config("storefolks.default_settings.$key", $default));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function updateSettings(array $values): void
    {
        $this->settings = array_merge($this->settings ?? [], $values);
        $this->save();
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<Domain, $this> */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    /**
     * The platform's own demo stores (one per theme, see storefolks:demo-stores), which are not merchants.
     *
     * @param  Builder<Store>  $query
     */
    public function scopeDemo(Builder $query): void
    {
        $query->where('settings->demo_store', true);
    }

    /**
     * Every store that belongs to a real merchant: all but the demo stores.
     *
     * @param  Builder<Store>  $query
     */
    public function scopeReal(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('settings->demo_store')->orWhere('settings->demo_store', '!=', true));
    }

    public function isDemo(): bool
    {
        return (bool) $this->setting('demo_store');
    }

    /** The free address, e.g. my-shop.example.com */
    public function domain(): string
    {
        return $this->slug.'.'.config('storefolks.store_domain');
    }
}
