<?php

namespace App\Apps\Restaurant\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use BelongsToStore;

    protected $table = 'restaurant_tickets';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['preparing_at' => 'datetime', 'ready_at' => 'datetime', 'done_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
