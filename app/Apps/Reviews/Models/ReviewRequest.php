<?php

namespace App\Apps\Reviews\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One invitation to review one product from one order. The token in the email link is the only way in. */
class ReviewRequest extends Model
{
    use BelongsToStore;

    protected $table = 'reviews_requests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['send_at' => 'datetime', 'sent_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
