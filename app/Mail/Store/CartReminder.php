<?php

namespace App\Mail\Store;

use App\Models\Cart;
use App\Models\Store;

/** One gentle reminder to a shopper who gave their email at checkout and left items behind. The link restores their cart. */
class CartReminder extends StoreMailable
{
    public function __construct(Store $store, public Cart $cart)
    {
        parent::__construct($store);
    }

    protected function subjectLine(): string
    {
        return "You left something in your cart at {$this->store->name}";
    }

    protected function template(): string
    {
        return 'mail.store.cart-reminder';
    }

    protected function data(): array
    {
        return [
            'name' => $this->cart->name ? explode(' ', trim($this->cart->name))[0] : null,
            'items' => collect($this->cart->items ?? [])->map(fn ($i) => [
                'title' => (string) ($i['title'] ?? ''),
                'variant' => $i['variant'] ?? null,
                'quantity' => (int) ($i['qty'] ?? 1),
                'price' => self::inr((int) ($i['price'] ?? 0) * (int) ($i['qty'] ?? 1)),
            ])->all(),
            'subtotal' => self::inr((int) $this->cart->subtotal),
            'cartUrl' => $this->storeUrl('/cart/recover/'.$this->cart->token),
        ];
    }
}
