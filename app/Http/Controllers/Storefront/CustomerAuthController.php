<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Customer;
use App\Notifications\Storefront\ResetCustomerPassword;
use App\Notifications\Storefront\VerifyCustomerEmail;
use App\Storefront\CustomerAccounts;
use App\Storefront\PagePresenter;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Shopper login, registration and logout on a store's own domain. */
class CustomerAuthController extends StorefrontBase
{
    public function __construct(PagePresenter $presenter, StorefrontProvisioner $provisioner, private CustomerAccounts $accounts)
    {
        parent::__construct($presenter, $provisioner);
    }

    public function show(Request $request, string $mode = 'login'): Response|RedirectResponse
    {
        $store = $this->store($request);

        if ($this->accounts->mode($store) === 'off') {
            return redirect('/');
        }

        if (Auth::guard('customer')->check()) {
            return redirect($this->accounts->safeNext($request->query('next')) ?? '/account');
        }

        return $this->renderType($request, 'login', [
            'auth' => [
                'mode' => $mode,
                'next' => $this->accounts->safeNext($request->query('next')),
                'guestCheckout' => $this->accounts->mode($store) !== 'required',
                'fromCheckout' => str_starts_with((string) $this->accounts->safeNext($request->query('next')), '/checkout'),
                'sent' => (bool) $request->session()->get('reset_sent'),
                'invalid' => (bool) $request->session()->get('reset_invalid'),
            ],
        ], ['title' => match ($mode) {
            'register' => 'Create account',
            'forgot' => 'Reset password',
            default => 'Log in',
        }.' - '.$store->name]);
    }

    public function showForgot(Request $request): Response|RedirectResponse
    {
        return $this->show($request, 'forgot');
    }

    /** Always answers the same way, so nobody can use this form to find out who has an account. */
    public function sendReset(Request $request): RedirectResponse
    {
        $store = $this->store($request);

        abort_if($this->accounts->mode($store) === 'off', 404);

        $email = mb_strtolower(trim($request->validate(['email' => ['required', 'email', 'max:255']])['email']));
        $key = 'customer-reset:'.$store->id.':'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['email' => 'Too many requests. Try again in a few minutes.']);
        }

        RateLimiter::hit($key, 300);

        $customer = Customer::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($customer?->hasAccount()) {
            // A mail problem must never break the page; the shopper can simply ask again.
            try {
                $customer->notify(new ResetCustomerPassword($store->name, $request->getHost()));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect('/account/forgot-password')->with('reset_sent', true);
    }

    public function showReset(Request $request, int $id, string $hash): Response|RedirectResponse
    {
        if (! $this->resettable($request, $id, $hash)) {
            return redirect('/account/forgot-password')->with('reset_invalid', true);
        }

        return $this->renderType($request, 'login', [
            'auth' => [
                'mode' => 'reset',
                'next' => null,
                'guestCheckout' => false,
                'fromCheckout' => false,
                'sent' => false,
                'invalid' => false,
                // The signed address itself: posting the new password back to it proves the link is still valid.
                'resetAction' => $request->fullUrl(),
            ],
        ], ['title' => 'Choose a new password - '.$this->store($request)->name]);
    }

    public function reset(Request $request, int $id, string $hash): RedirectResponse
    {
        $customer = $this->resettable($request, $id, $hash);

        if (! $customer) {
            return redirect('/account/forgot-password')->with('reset_invalid', true);
        }

        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:100', 'confirmed']]);

        // The link came to this inbox, so the address is confirmed too. Rotating the token signs out other devices.
        $customer->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
            'email_verified_at' => $customer->email_verified_at ?? now(),
        ])->save();

        return redirect('/account/login')->with('success', 'Password changed. Log in with your new password.');
    }

    /** The shopper a valid, unused reset link belongs to. */
    private function resettable(Request $request, int $id, string $hash): ?Customer
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $customer = Customer::query()->find($id);

        if (! $customer?->hasAccount() || ! hash_equals(ResetCustomerPassword::fingerprint($customer), $hash)) {
            return null;
        }

        return $customer;
    }

    public function showRegister(Request $request): Response|RedirectResponse
    {
        return $this->show($request, 'register');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ]);

        $key = 'customer-login:'.$this->store($request)->id.':'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in a minute.']);
        }

        $guard = Auth::guard('customer');

        if (! $guard->attempt(['email' => $data['email'], 'password' => $data['password']], (bool) ($data['remember'] ?? false))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'Those details do not match an account.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        /** @var Customer $customer */
        $customer = $guard->user();
        $customer->forceFill(['last_login_at' => now()])->save();

        return redirect($this->accounts->safeNext($request->input('next')) ?? '/account');
    }

    public function register(Request $request): RedirectResponse
    {
        $store = $this->store($request);

        abort_if($this->accounts->mode($store) === 'off', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], ['phone.regex' => 'Enter a valid 10-digit mobile number.']);

        $customer = $this->accounts->register($data);

        if (! $customer) {
            throw ValidationException::withMessages(['email' => 'An account with this email already exists. Log in instead.']);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();
        \App\Events\CustomerRegistered::dispatch($customer);

        // A mail problem must never stop someone signing up; they can ask for the email again.
        try {
            $customer->notify(new VerifyCustomerEmail($store->name, $request->getHost()));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect($this->accounts->safeNext($request->input('next')) ?? '/account');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
