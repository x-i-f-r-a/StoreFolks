<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $guarded = [];

    protected $appends = ['image_url', 'unfulfilled_quantity'];

    public function getImageUrlAttribute(): ?string
    {
        return Media::url($this->image_path);
    }

    public function getUnfulfilledQuantityAttribute(): int
    {
        return max(0, $this->quantity - $this->fulfilled_quantity - $this->refunded_quantity);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
