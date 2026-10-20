<?php

namespace App\Storefront;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** Rules for shopper accounts: whether they exist, who can claim what, which orders an account may see. */
class CustomerAccounts
{
    /** @return 'optional'|'required'|'off' */
    public function mode(Store $store): string
    {
        $mode = $store->setting('customer_accounts');

        return in_array($mode, ['optional', 'required', 'off'], true) ? $mode : 'optional';
    }

    public function current(): ?Customer
    {
        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        return $customer;
    }

    /** Only same-site paths are allowed as a place to go after login, never another website. */
    public function safeNext(mixed $next): ?string
    {
        if (! is_string($next) || ! str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) {
            return null;
        }

        return $next;
    }

    /**
     * Create an account, or turn a guest record (made by an earlier order) into one.
     * Returns null when the email already has an account.
     *
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $data
     */
    public function register(array $data): ?Customer
    {
        $email = mb_strtolower(trim($data['email']));
        [$first, $last] = array_pad(explode(' ', trim($data['name']), 2), 2, null);
        $existing = Customer::query()->where('email', $email)->first();

        if ($existing?->hasAccount()) {
            return null;
        }

        $attributes = ['password' => $data['password'], 'account_created_at' => now(), 'email_verified_at' => null];

        if ($existing) {
            // Keep what the earlier order recorded; fill gaps only. Past orders stay hidden until the email is confirmed.
            $existing->update($attributes + array_filter(['phone' => $existing->phone ? null : ($data['phone'] ?? null)]));

            return $existing;
        }

        return Customer::create($attributes + [
            'first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $data['phone'] ?? null,
        ]);
    }

    /**
     * Orders this account may see. Orders from before the account existed belong to a guest record,
     * so they only appear once the shopper has confirmed the email.
     *
     * @return Builder<Order>
     */
    public function orders(Customer $customer): Builder
    {
        $query = Order::query()->where('customer_id', $customer->id);

        if (! $customer->hasVerifiedEmail() && $customer->account_created_at) {
            $query->where('created_at', '>=', $customer->account_created_at);
        }

        return $query;
    }

    /** How many past orders are waiting on email confirmation. */
    public function hiddenOrders(Customer $customer): int
    {
        return $customer->hasVerifiedEmail() ? 0 : Order::query()->where('customer_id', $customer->id)->count() - $this->orders($customer)->count();
    }
}
