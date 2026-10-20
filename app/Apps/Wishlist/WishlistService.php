<?php

namespace App\Apps\Wishlist;

use App\Apps\Wishlist\Models\WishlistItem;
use App\Models\Product;
use App\Storefront\CustomerAccounts;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** A shopper's saved products. Logged-in shoppers keep them on their account; guests keep them for their browser and bring them along at login. */
class WishlistService
{
    private const TOKEN = 'wishlist.token';

    /** The most one shopper can save, so a list can never grow without limit. */
    public const MAX = 200;

    public function __construct(private Session $session, private CustomerAccounts $accounts) {}

    /** @return Builder<WishlistItem> */
    private function mine(): Builder
    {
        $customer = $this->accounts->current();

        if ($customer) {
            $this->merge($customer->id);

            return WishlistItem::query()->where('customer_id', $customer->id);
        }

        return WishlistItem::query()->whereNull('customer_id')->where('token', (string) $this->session->get(self::TOKEN, '-'));
    }

    /** A guest's list becomes the customer's once they log in; products they already saved are not doubled. */
    private function merge(int $customerId): void
    {
        $token = $this->session->get(self::TOKEN);

        if (! $token) {
            return;
        }

        $have = WishlistItem::query()->where('customer_id', $customerId)->pluck('product_id')->all();

        foreach (WishlistItem::query()->whereNull('customer_id')->where('token', $token)->get() as $item) {
            in_array($item->product_id, $have, true) ? $item->delete() : $item->update(['customer_id' => $customerId, 'token' => null]);
        }

        $this->session->forget(self::TOKEN);
    }

    /** @return array<int, int> Product ids, newest first. */
    public function ids(): array
    {
        return $this->mine()->latest('id')->limit(self::MAX)->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Save or remove a product. Returns whether it is saved now. Only active products of this store can be saved. */
    public function toggle(int $productId): bool
    {
        $existing = $this->mine()->where('product_id', $productId)->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        if (! Product::query()->where('status', 'active')->whereKey($productId)->exists() || $this->mine()->count() >= self::MAX) {
            return false;
        }

        $customer = $this->accounts->current();
        WishlistItem::query()->create([
            'product_id' => $productId,
            'customer_id' => $customer?->id,
            'token' => $customer ? null : ($this->session->get(self::TOKEN) ?? tap(Str::random(40), fn ($t) => $this->session->put(self::TOKEN, $t))),
        ]);

        return true;
    }
}
