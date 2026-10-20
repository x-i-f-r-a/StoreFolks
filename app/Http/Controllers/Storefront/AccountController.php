<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Notifications\Storefront\VerifyCustomerEmail;
use App\Storefront\CustomerAccounts;
use App\Storefront\OrderPresenter;
use App\Storefront\PagePresenter;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** A logged-in shopper's own pages: overview, orders, profile, saved addresses. */
class AccountController extends StorefrontBase
{
    public function __construct(
        PagePresenter $presenter,
        StorefrontProvisioner $provisioner,
        private CustomerAccounts $accounts,
        private OrderPresenter $orders,
    ) {
        parent::__construct($presenter, $provisioner);
    }

    public function overview(Request $request): Response
    {
        $customer = $this->customer();
        $orders = $this->accounts->orders($customer);

        return $this->view($request, 'overview', [
            'stats' => ['orders' => (clone $orders)->count(), 'spent' => (int) (clone $orders)->where('status', '!=', 'cancelled')->sum('total')],
            'orders' => (clone $orders)->latest('placed_at')->latest('id')->limit(3)->get()->map(fn ($o) => $this->orders->summary($o))->all(),
            'addresses' => $this->addresses($customer),
        ]);
    }

    public function orders(Request $request): Response
    {
        $paginator = $this->accounts->orders($this->customer())->latest('placed_at')->latest('id')->paginate(10)->withQueryString();

        return $this->view($request, 'orders', [
            'orders' => $paginator->getCollection()->map(fn ($o) => $this->orders->summary($o))->all(),
            'pagination' => ['page' => $paginator->currentPage(), 'lastPage' => $paginator->lastPage(), 'total' => $paginator->total()],
        ]);
    }

    public function order(Request $request, int $number): Response
    {
        $order = $this->accounts->orders($this->customer())->where('number', $number)->first();

        if (! $order) {
            return $this->notFound($request);
        }

        return $this->view($request, 'order', ['order' => $this->orders->detail($order)]);
    }

    public function profile(Request $request): Response
    {
        return $this->view($request, 'profile');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customer = $this->customer();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'accepts_marketing' => ['boolean'],
        ], ['phone.regex' => 'Enter a valid 10-digit mobile number.']);

        [$first, $last] = array_pad(explode(' ', trim($data['name']), 2), 2, null);
        $customer->update(['first_name' => $first, 'last_name' => $last, 'phone' => $data['phone'] ?? null, 'accepts_marketing' => (bool) ($data['accepts_marketing'] ?? false)]);

        return back()->with('success', 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $customer = $this->customer();

        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], (string) $customer->password)) {
            throw ValidationException::withMessages(['current_password' => 'That is not your current password.']);
        }

        $customer->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function addressesPage(Request $request): Response
    {
        return $this->view($request, 'addresses', ['addresses' => $this->addresses($this->customer())]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $customer = $this->customer();
        $data = $this->validateAddress($request);

        abort_if($customer->addresses()->count() >= 10, 422, 'You can save up to 10 addresses.');

        $makeDefault = (bool) ($data['is_default'] ?? false) || $customer->addresses()->doesntExist();
        unset($data['is_default']);

        if ($makeDefault) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $customer->addresses()->create($data + ['is_default' => $makeDefault]);

        return back()->with('success', 'Address saved.');
    }

    public function updateAddress(Request $request, int $id): RedirectResponse
    {
        $customer = $this->customer();
        $address = $customer->addresses()->findOrFail($id);
        $data = $this->validateAddress($request);
        $makeDefault = (bool) ($data['is_default'] ?? false);
        unset($data['is_default']);

        if ($makeDefault) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $address->update($data + ($makeDefault ? ['is_default' => true] : []));

        return back()->with('success', 'Address updated.');
    }

    public function destroyAddress(int $id): RedirectResponse
    {
        $customer = $this->customer();
        $address = $customer->addresses()->findOrFail($id);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $customer->addresses()->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Address removed.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $customer = $this->customer();

        if (! $customer->hasVerifiedEmail()) {
            // A mail problem must never stop someone signing up; they can ask for the email again.
            try {
                $customer->notify(new VerifyCustomerEmail($this->store($request)->name, $request->getHost()));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'We sent you a new confirmation email.');
    }

    /** Opened from the email link. The signature proves the link came from us, and the hash ties it to the address. */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $customer = Customer::query()->find($id);

        abort_unless($customer && hash_equals(sha1((string) $customer->email), $hash), 403);

        if (! $customer->hasVerifiedEmail()) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect(Auth::guard('customer')->check() ? '/account' : '/account/login')->with('success', 'Email confirmed.');
    }

    private function customer(): Customer
    {
        /** @var Customer $customer */
        $customer = $this->accounts->current();

        return $customer;
    }

    /** @return array<int, array<string, mixed>> */
    private function addresses(Customer $customer): array
    {
        return $customer->addresses()->orderByDesc('is_default')->orderBy('id')->get()->map(fn (CustomerAddress $a) => [
            'id' => $a->id, 'name' => $a->name, 'phone' => $a->phone, 'line1' => $a->line1, 'line2' => $a->line2,
            'city' => $a->city, 'state' => $a->state, 'pincode' => $a->pincode, 'isDefault' => $a->is_default,
        ])->all();
    }

    /** @return array<string, mixed> */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', Rule::in(config('storefolks.states'))],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'is_default' => ['boolean'],
        ], ['phone.regex' => 'Enter a valid 10-digit mobile number.', 'pincode.regex' => 'Enter a valid 6-digit PIN code.', 'state.in' => 'Choose your state.']);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function view(Request $request, string $view, array $extra = []): Response
    {
        $customer = $this->customer();

        return $this->renderType($request, 'account', [
            'account' => [
                'view' => $view,
                'customer' => [
                    'name' => $customer->full_name, 'firstName' => $customer->first_name, 'lastName' => $customer->last_name,
                    'email' => $customer->email, 'phone' => $customer->phone, 'verified' => $customer->hasVerifiedEmail(),
                    'acceptsMarketing' => (bool) $customer->accepts_marketing,
                ],
                'hiddenOrders' => $this->accounts->hiddenOrders($customer),
                // Pages apps add to the account menu (reward coins, store credit).
                'links' => app(\App\Platform\Apps\Extensions::class)->accountLinks($this->store($request)->id, $customer),
            ] + $extra,
            'states' => config('storefolks.states'),
        ], ['title' => 'My account - '.$this->store($request)->name]);
    }
}
