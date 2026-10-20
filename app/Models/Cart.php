<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A shopper's cart as the store saw it: what was in it, who they are if they got as far as giving contact details,
 * and whether it turned into an order. The live cart itself stays in the session (see CartService).
 */
class Cart extends Model
{
    use BelongsToStore;

    /** Hours without activity before a cart with something in it counts as abandoned. */
    public const ABANDONED_AFTER_HOURS = 1;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'checkout_started_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'recovered_at' => 'datetime',
        ];
    }

    /** @param Builder<Cart> $query */
    public function scopeAbandoned(Builder $query): void
    {
        $query->whereNull('converted_order_id')->where('item_count', '>', 0)
            ->where('last_activity_at', '<', now()->subHours(self::ABANDONED_AFTER_HOURS));
    }

    public function hasContact(): bool
    {
        return filled($this->email) || filled($this->phone);
    }
}
