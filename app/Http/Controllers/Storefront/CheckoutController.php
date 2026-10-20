<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Store;
use App\Platform\Apps\Extensions;
use App\Payments\PaymentContext;
use App\Payments\PaymentFailed;
use App\Payments\PaymentFlow;
use App\Payments\PaymentRegistry;
use App\Services\OrderPricing;
use App\Services\OrderService;
use App\Storefront\CartService;
use App\Storefront\CartTracker;
use App\Storefront\CustomerAccounts;
use App\Storefront\PagePresenter;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController extends StorefrontBase
{
    public function __construct(
        PagePresenter $presenter,
        StorefrontProvisioner $provisioner,
        private CartService $cart,
        private OrderService $orders,
        private OrderPricing $pricing,
        private CustomerAccounts $accounts,
        private PaymentRegistry $gateways,
        private PaymentFlow $payments,
        private CartTracker $tracker,
    ) {
        parent::__construct($presenter, $provisioner);
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $store = $this->store($request);

        // Stores that only sell to logged-in shoppers send everyone else to log in first.
        if ($this->accounts->mode($store) === 'required' && ! $this->accounts->current()) {
            return redirect('/account/login?next=/checkout');
        }

        // Reaching checkout is worth knowing about: it is where abandoned checkouts start.
        $this->tracker->contact(customerId: $this->accounts->current()?->id);

        $mode = app(Extensions::class)->checkoutMode($store->id);
        $delivery = ! $mode || $mode['address'];
        $state = in_array($request->query('state'), config('storefolks.states'), true) ? $request->query('state') : ($delivery ? null : $store->state);
        $context = $this->paymentContext($store, $state);
        $methods = $this->paymentMethods($store, $context);
        $payment = in_array($request->query('payment'), array_column($methods, 'id'), true) ? $request->query('payment') : ($methods[0]['id'] ?? 'cod');

        return $this->renderType($request, 'checkout', [
            'cart' => $this->cart->quote($store, $request->integer('shipping') ?: null, $payment, $state, $delivery),
            'paymentMethods' => $methods,
            // Methods this store offers that this order cannot use, with the reason, so the shopper is told rather than left guessing.
            'paymentUnavailable' => $this->gateways->unavailable($store, $context),
            'payment' => $payment,
            'states' => config('storefolks.states'),
            'checkout' => $this->checkoutAccount($store) + ['mode' => $mode ? collect($mode)->only(['type', 'label', 'address', 'help', 'table', 'incomplete'])->all() : null],
        ], ['title' => 'Checkout - '.$store->name]);
    }

    public function place(Request $request): RedirectResponse
    {
        $store = $this->store($request);
        // A store whose plan has lapsed (and only when the platform enforces billing) takes no new orders.
        if (app(\App\Billing\Billing::class)->blocked($store)) {
            throw ValidationException::withMessages(['cart' => 'This store cannot take orders right now. Please try again later.']);
        }

        $methods = array_column($this->paymentMethods($store, $this->paymentContext($store, null)), 'id');

        if ($methods === []) {
            throw ValidationException::withMessages(['payment_method' => 'This store is not accepting orders right now.']);
        }

        $customer = $this->accounts->current();

        if ($this->accounts->mode($store) === 'required' && ! $customer) {
            return redirect('/account/login?next=/checkout');
        }

        $lines = $this->cart->lines();

        if ($lines === []) {
            return redirect('/cart');
        }

        // An app can change what checkout needs: takeaway and dine-in orders have no address and no shipping.
        $mode = app(Extensions::class)->checkoutMode($store->id);
        $delivery = ! $mode || $mode['address'];

        if ($mode && $mode['incomplete']) {
            throw ValidationException::withMessages(['cart' => $mode['incomplete']]);
        }

        $needs = $delivery ? 'required' : 'nullable';

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            // A guest gives an email so the store can reach them; a logged-in shopper's email is already known.
            'email' => [$customer ? 'nullable' : 'required', 'email', 'max:255'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'line1' => [$needs, 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => [$needs, 'string', 'max:100'],
            'state' => [$needs, Rule::in(config('storefolks.states'))],
            'pincode' => [$needs, 'regex:/^[1-9]\d{5}$/'],
            'shipping_rate_id' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'payment_method' => ['required', Rule::in($methods)],
            'notes' => ['nullable', 'string', 'max:500'],
            'save_address' => ['boolean'],
        ], [
            'email.required' => 'Enter your email so we can send your order details.',
            'phone.regex' => 'Enter a valid 10-digit mobile number.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
            'state.in' => 'Choose your state.',
        ]);

        // The rules of a cash-type method (PIN codes, order value, repeat orders) are checked on the full details, here as well as on the page.
        // With nothing to deliver the order is priced and checked as a sale in the store's own state and PIN code.
        if (! $delivery) {
            $data = array_merge($data, ['state' => $store->state, 'city' => $store->city, 'pincode' => $store->pincode, 'line1' => $mode['label'], 'line2' => null, 'shipping_rate_id' => null]);
        }

        $refusal = $this->gateways->refusal($data['payment_method'], $store, $this->paymentContext($store, $data['state'], $data['pincode'], $data['phone'], $data['email'] ?? $customer?->email));

        if ($refusal !== null) {
            throw ValidationException::withMessages(['payment_method' => $refusal]);
        }

        $quote = $this->cart->quote($store, $data['shipping_rate_id'] ?? null, $data['payment_method'], $data['state'], $delivery);
        [$first, $last] = array_pad(explode(' ', trim($data['name']), 2), 2, null);

        $address = [
            'name' => $data['name'], 'phone' => $data['phone'], 'line1' => $data['line1'], 'line2' => $data['line2'] ?? null,
            'city' => $data['city'], 'state' => $data['state'], 'pincode' => $data['pincode'],
        ];

        try {
            $order = $this->orders->create($store, [
                'items' => array_map(fn ($l) => ['variant_id' => $l['variant']->id, 'quantity' => $l['qty']], $lines),
                'customer_id' => $customer?->id,
                'customer' => ['first_name' => $first, 'last_name' => $last, 'email' => $data['email'] ?? null, 'phone' => $data['phone']],
                'email' => $customer?->email ?? $data['email'] ?? null,
                'phone' => $data['phone'],
                'shipping_address' => $address,
                'payment_method' => $data['payment_method'],
                'discount_code' => $quote['discountCode'],
                'shipping_rate_id' => $quote['shippingId'],
                'notes' => trim(($mode['note'] ?? '').(filled($data['notes'] ?? null) ? "\n".$data['notes'] : '')) ?: null,
                'tags' => $mode['tags'] ?? null,
            ], null, 'online_store');
        } catch (ValidationException $e) {
            // Stock or code problems found at the last moment go back to the cart.
            throw ValidationException::withMessages(['cart' => collect($e->errors())->flatten()->first()]);
        }

        $this->tracker->converted($order);

        if ($customer && ($data['save_address'] ?? false) && $customer->addresses()->count() < 10) {
            $customer->addresses()->firstOrCreate(
                ['line1' => $address['line1'], 'pincode' => $address['pincode']],
                $address + ['is_default' => $customer->addresses()->doesntExist()],
            );
        }

        if ($this->payments->isOnline($order)) {
            try {
                $url = $this->payments->begin($order, $store);
            } catch (PaymentFailed $e) {
                report($e);
                // Nothing was paid: put the stock back and keep the cart so the shopper can try again.
                $this->orders->cancel($order, 'Could not start payment', notifyCustomer: false);

                throw ValidationException::withMessages(['cart' => 'We could not reach the payment page. Please try again in a moment.']);
            }

            $this->cart->clear();

            return Inertia::location($url);
        }

        $this->cart->clear();

        return redirect('/orders/'.$order->public_token);
    }

    /** The checkout form reports contact details as they are filled in, so an abandoned checkout can be followed up. */
    public function contact(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'], 'email' => ['nullable', 'email:rfc', 'max:255'], 'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
        ]);

        $this->tracker->contact($data['name'] ?? null, $data['email'] ?? null, $data['phone'] ?? null, $this->accounts->current()?->id);

        return response()->noContent();
    }

    /**
     * What the checkout form needs to offer login or guest checkout and to prefill a returning shopper.
     *
     * @return array<string, mixed>
     */
    private function checkoutAccount(Store $store): array
    {
        $customer = $this->accounts->current();
        $mode = $this->accounts->mode($store);

        return [
            'accounts' => $mode,
            'guestAllowed' => $mode !== 'required',
            'customer' => $customer ? [
                'name' => $customer->full_name, 'email' => $customer->email, 'phone' => $customer->phone,
                'addresses' => $customer->addresses()->orderByDesc('is_default')->orderBy('id')->get()->map(fn ($a) => [
                    'id' => $a->id, 'name' => $a->name, 'phone' => $a->phone, 'line1' => $a->line1, 'line2' => $a->line2,
                    'city' => $a->city, 'state' => $a->state, 'pincode' => $a->pincode, 'isDefault' => $a->is_default,
                ])->all(),
            ] : null,
        ];
    }

    /** @return array<int, array{id: string, label: string, fee: int, note: ?string}> */
    private function paymentMethods(Store $store, PaymentContext $context): array
    {
        return $this->gateways->methods($store, $context);
    }

    private function paymentContext(Store $store, ?string $state, ?string $pincode = null, ?string $phone = null, ?string $email = null): PaymentContext
    {
        $quote = $this->cart->quote($store, null, '', $state);

        return new PaymentContext(
            max(0, $quote['subtotal'] - $quote['discountTotal']),
            $state, $pincode, $phone, $email,
            array_values(array_filter(array_map(fn ($l) => $l['variant']->product_id ?? null, $this->cart->lines()))),
        );
    }
}
