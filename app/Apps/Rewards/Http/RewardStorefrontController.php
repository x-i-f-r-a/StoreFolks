<?php

namespace App\Apps\Rewards\Http;

use App\Apps\Rewards\Models\RewardEntry;
use App\Apps\Rewards\RewardService;
use App\Storefront\CartService;
use App\Storefront\CustomerAccounts;
use App\Storefront\PagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** The rewards page and spending coins from the cart. Both need a logged-in shopper: coins belong to an account. */
class RewardStorefrontController
{
    public function __construct(private RewardService $rewards, private CustomerAccounts $accounts, private PagePresenter $presenter) {}

    public function show(Request $request): Response
    {
        $store = $request->attributes->get('storefront.store');
        $customer = $this->accounts->current();
        $per = $this->rewards->perHundred($store);

        return Inertia::render('rewards', [
            ...$this->presenter->shell($store),
            'rewards' => [
                'accounts' => $this->accounts->mode($store),
                'customer' => $customer ? ['name' => $customer->first_name, 'balance' => max(0, $this->rewards->balance($customer))] : null,
                'per100' => $per,
                'signupBonus' => $this->rewards->signupBonus($store),
                'coinsPerRupee' => $this->rewards->coinsPerRupee($store),
                'minRedeem' => $this->rewards->minRedeem($store),
                'history' => $customer ? RewardEntry::query()->where('customer_id', $customer->id)->latest('id')->limit(25)->get()->map(fn (RewardEntry $e) => [
                    'points' => $e->points, 'note' => $e->note, 'date' => $e->created_at?->toIso8601String(),
                ])->all() : [],
            ],
        ])->toResponse($request);
    }

    /** Turn as many coins as this cart can use into a single-use code and put it on the cart. */
    public function redeem(Request $request, CartService $cart): RedirectResponse
    {
        $store = $request->attributes->get('storefront.store');
        $customer = $this->accounts->current();

        if (! $customer) {
            return redirect('/account/login?next=/cart');
        }

        $quote = $cart->quote($store);

        // One code per order: spending coins replaces nothing the shopper already chose.
        if ($quote['discountCode']) {
            return back()->withErrors(['discount_code' => 'Remove your discount code first: coins cannot be combined with another code.']);
        }

        $code = $this->rewards->redeemFor($customer, $store, max(0, $quote['subtotal'] - $quote['discountTotal']));
        $cart->applyDiscount($code->code);

        return redirect('/cart');
    }
}
