<?php

namespace App\Apps\StoreCredit\Http;

use App\Apps\StoreCredit\CreditService;
use App\Apps\StoreCredit\Models\CreditEntry;
use App\Storefront\CartService;
use App\Storefront\CustomerAccounts;
use App\Storefront\PagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** The shopper's credit page and spending credit from the cart. Credit belongs to an account, so both need a logged-in shopper. */
class CreditStorefrontController
{
    public function __construct(private CreditService $credit, private CustomerAccounts $accounts, private PagePresenter $presenter) {}

    public function show(Request $request): Response
    {
        $store = $request->attributes->get('storefront.store');
        $customer = $this->accounts->current();

        return Inertia::render('credit', [
            ...$this->presenter->shell($store),
            'credit' => [
                'accounts' => $this->accounts->mode($store),
                'customer' => $customer ? ['name' => $customer->first_name, 'balance' => max(0, $this->credit->balance($customer))] : null,
                'history' => $customer ? CreditEntry::query()->where('customer_id', $customer->id)->latest('id')->limit(25)->get()->map(fn (CreditEntry $e) => [
                    'amount' => $e->amount, 'note' => $e->note, 'date' => $e->created_at?->toIso8601String(),
                ])->all() : [],
            ],
        ])->toResponse($request);
    }

    /** Turn as much credit as this cart can use into a single-use code and put it on the cart. */
    public function redeem(Request $request, CartService $cart): RedirectResponse
    {
        $store = $request->attributes->get('storefront.store');
        $customer = $this->accounts->current();

        if (! $customer || ! $this->credit->useAtCart($store)) {
            return redirect('/account/login?next=/cart');
        }

        $quote = $cart->quote($store);

        if ($quote['discountCode']) {
            return back()->withErrors(['discount_code' => 'Remove your discount code first: credit cannot be combined with another code.']);
        }

        $code = $this->credit->redeemFor($customer, max(0, $quote['subtotal'] - $quote['discountTotal']));
        $cart->applyDiscount($code->code);

        return redirect('/cart');
    }
}
