<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A shopper of one store. Without a password it is a guest record made by an
 * order; with one it is an account the shopper can log in to on the storefront.
 */
class Customer extends Authenticatable
{
    use BelongsToStore, HasFactory, Notifiable;

    protected $guarded = [];

    protected $appends = ['full_name'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'accepts_marketing' => 'boolean',
            'last_order_at' => 'datetime',
            'total_spent' => 'integer',
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'account_created_at' => 'datetime',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function hasAccount(): bool
    {
        return $this->password !== null;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** @return HasMany<CustomerAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
