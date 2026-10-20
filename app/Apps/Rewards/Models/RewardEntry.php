<?php

namespace App\Apps\Rewards\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardEntry extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
