<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function appliesTo(int $subtotal): bool
    {
        return $this->is_active
            && ($this->min_subtotal === null || $subtotal >= $this->min_subtotal)
            && ($this->max_subtotal === null || $subtotal <= $this->max_subtotal);
    }
}
