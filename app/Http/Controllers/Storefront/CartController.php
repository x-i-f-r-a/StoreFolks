<?php

namespace App\Http\Controllers\Storefront;

use App\Events\CartItemAdded;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Storefront\CartService;
use App\Storefront\CartTracker;
use App\Storefront\PagePresenter;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CartController extends StorefrontBase
{
    public function __construct(PagePresenter $presenter, StorefrontProvisioner $provisioner, private CartService $cart)
    {
        parent::__construct($presenter, $provisioner);
    }

    public function show(Request $request): Response
    {
        $store = $this->store($request);
        $quote = $this->cart->quote($store);

        return $this->renderType($request, 'cart', [
            // Offers from apps (reward coins, store credit) sit beside the discount code.
            'cart' => $quote + ['perks' => app(\App\Platform\Apps\Extensions::class)->cartPerks($store->id, app(\App\Storefront\CustomerAccounts::class)->current(), $quote)],
        ], ['title' => 'Your cart - '.$this->store($request)->name]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $this->cart->add((int) $data['variant_id'], (int) ($data['quantity'] ?? 1));

        // Apps (analytics, for one) may want to know. The cart has already accepted it, so the variant exists.
        if ($variant = ProductVariant::query()->with('product:id,title')->find((int) $data['variant_id'])) {
            CartItemAdded::dispatch($this->store($request)->id, $variant->product_id, $variant->id, (string) $variant->product?->title, (int) ($data['quantity'] ?? 1), (int) $variant->price);
        }

        return back();
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $this->cart->set((int) $data['variant_id'], (int) $data['quantity']);

        return back();
    }

    public function remove(Request $request): RedirectResponse
    {
        $this->cart->remove((int) $request->validate(['variant_id' => ['required', 'integer', 'min:1', 'max:4294967295']])['variant_id']);

        return back();
    }

    /** A link the merchant sent to someone who left items behind: put them back in the cart and carry on. */
    public function recover(Request $request, string $token): RedirectResponse
    {
        $cart = Cart::query()->whereNull('converted_order_id')->where('token', $token)->first();

        // Carry on with the same record first, so the items added below update it rather than start another.
        if ($cart) {
            app(CartTracker::class)->resume($cart);
        }

        foreach ($cart?->items ?? [] as $item) {
            try {
                $this->cart->add((int) $item['variant_id'], (int) $item['qty']);
            } catch (ValidationException) {
                // Sold out or no longer sold since: the rest of the cart is still worth restoring.
            }
        }

        return redirect('/cart');
    }

    public function discount(Request $request): RedirectResponse
    {
        $code = $request->validate(['code' => ['nullable', 'string', 'max:40']])['code'] ?? '';

        $code === '' ? $this->cart->removeDiscount() : $this->cart->applyDiscount($code);

        return back();
    }
}
