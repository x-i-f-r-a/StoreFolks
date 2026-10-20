<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'track_inventory' => 'boolean',
            'allow_backorder' => 'boolean',
            'requires_shipping' => 'boolean',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'cost' => 'integer',
            'inventory_quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isInStock(int $quantity = 1): bool
    {
        return ! $this->track_inventory || $this->allow_backorder || $this->inventory_quantity >= $quantity;
    }
}
