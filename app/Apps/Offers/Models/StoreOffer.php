<?php

namespace App\Apps\Offers\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class StoreOffer extends Model
{
    use BelongsToStore;

    public const KINDS = ['bank' => 'Bank offer', 'upi' => 'UPI offer', 'emi' => 'No-cost EMI', 'coupon' => 'Coupon', 'general' => 'Offer'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
