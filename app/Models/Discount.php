<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'once_per_customer' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'value' => 'integer',
        ];
    }

    public function isCurrentlyValid(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture())
            && (! $this->usage_limit || $this->used_count < $this->usage_limit);
    }
}
