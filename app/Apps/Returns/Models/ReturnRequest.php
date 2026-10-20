<?php

namespace App\Apps\Returns\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    use BelongsToStore;

    protected $table = 'returns_requests';

    protected $guarded = [];

    public const STATUSES = ['requested', 'approved', 'rejected', 'received', 'completed', 'cancelled'];

    /** What a shopper can pick, and what the merchant reads. */
    public const REASONS = [
        'damaged' => 'Arrived damaged',
        'wrong_item' => 'Wrong item sent',
        'not_as_described' => 'Not as described',
        'size_fit' => 'Size or fit',
        'quality' => 'Quality is not good',
        'changed_mind' => 'Changed my mind',
        'other' => 'Something else',
    ];

    protected function casts(): array
    {
        return ['items' => 'array', 'resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
