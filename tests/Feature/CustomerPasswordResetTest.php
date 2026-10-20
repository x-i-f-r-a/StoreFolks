<?php

use App\Models\Customer;
use App\Models\Store;
use App\Notifications\Storefront\ResetCustomerPassword;
use App\Storefront\StorefrontProvisioner;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// Helpers (accountShop, register) and the ACCT host constant come from CustomerAccountsTest.php.

function resetLink(Customer $customer, string $host = 'acme.shops.test'): string
{
    return URL::temporarySignedRoute('storefront.account.reset', now()->addHour(), [
        'storeHost' => $host, 'id' => $customer->id, 'hash' => ResetCustomerPassword::fingerprint($customer),
    ]);
}

test('the forgot password page renders as a mode of the login page', function () {
    accountShop();

    $this->get(ACCT.'/account/forgot-password')->assertOk()->assertInertia(fn ($p) => $p
        ->where('page.type', 'login')
        ->where('context.auth.mode', 'forgot')
        ->where('context.auth.sent', false));
});

test('an account holder is emailed a reset link and everyone else gets the same answer', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout');

    $this->post(ACCT.'/account/forgot-password', ['email' => 'ASHA@example.com'])->assertRedirect('/account/forgot-password')->assertSessionHas('reset_sent');
    Notification::assertSentTo(Customer::query()->first(), ResetCustomerPassword::class);

    Notification::fake();
    // An unknown address gets an identical response and nothing is sent, so the form cannot reveal who shops here.
    $this->post(ACCT.'/account/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect('/account/forgot-password')->assertSessionHas('reset_sent');
    Notification::assertNothingSent();

    $this->post(ACCT.'/account/forgot-password', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
});

test('a guest record from an earlier order cannot be reset until it has an account', function () {
    Notification::fake();
    accountShop();
    Customer::create(['first_name' => 'Guest', 'email' => 'guest@example.com']);

    $this->post(ACCT.'/account/forgot-password', ['email' => 'guest@example.com'])->assertSessionHas('reset_sent');
    Notification::assertNothingSent();
});

test('reset requests are limited per address', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout');

    foreach (range(1, 3) as $i) {
        $this->post(ACCT.'/account/forgot-password', ['email' => 'asha@example.com'])->assertSessionHasNoErrors();
    }

    $this->post(ACCT.'/account/forgot-password', ['email' => 'asha@example.com'])->assertSessionHasErrors('email');
});

test('the reset email is the stores own and the link works once', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout');
    $customer = Customer::query()->first();

    $mail = (new ResetCustomerPassword('Acme Threads', 'acme.shops.test'))->toMail($customer);
    $html = $mail->render();
    expect($mail->subjectText)->toBe('Reset your Acme Threads password')
        ->and($mail->actionUrl)->toContain('acme.shops.test/account/reset/'.$customer->id)
        ->and($mail->hasFrom(config('mail.from.address'), 'Acme Threads'))->toBeTrue()
        ->and($html)->toContain('Acme Threads')->not->toContain(config('app.name'));

    $url = resetLink($customer);

    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p
        ->where('context.auth.mode', 'reset')
        ->where('context.auth.resetAction', $url));

    $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    $this->post($url, ['password' => 'brand-new-pass', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');

    $this->post($url, ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertRedirect('/account/login')->assertSessionHas('success');
    $customer->refresh();
    expect(Hash::check('brand-new-pass', $customer->password))->toBeTrue()->and($customer->hasVerifiedEmail())->toBeTrue();

    $this->post(ACCT.'/account/login', ['email' => 'asha@example.com', 'password' => 'brand-new-pass'])->assertRedirect('/account');
    $this->post(ACCT.'/account/logout');

    // The same link is now spent.
    $this->get($url)->assertRedirect('/account/forgot-password')->assertSessionHas('reset_invalid');
    $this->post($url, ['password' => 'another-pass-99', 'password_confirmation' => 'another-pass-99'])->assertRedirect('/account/forgot-password');
    expect(Hash::check('brand-new-pass', $customer->refresh()->password))->toBeTrue();
});

test('expired, tampered or wrong links are refused kindly', function () {
    Notification::fake();
    accountShop();
    register($this);
    $this->post(ACCT.'/account/logout');
    $customer = Customer::query()->first();

    $expired = URL::temporarySignedRoute('storefront.account.reset', now()->subMinute(), [
        'storeHost' => 'acme.shops.test', 'id' => $customer->id, 'hash' => ResetCustomerPassword::fingerprint($customer),
    ]);
    $this->get($expired)->assertRedirect('/account/forgot-password')->assertSessionHas('reset_invalid');

    $this->get(ACCT.'/account/reset/'.$customer->id.'/'.ResetCustomerPassword::fingerprint($customer))->assertRedirect('/account/forgot-password');

    $wrongHash = URL::temporarySignedRoute('storefront.account.reset', now()->addHour(), ['storeHost' => 'acme.shops.test', 'id' => $customer->id, 'hash' => sha1('guess')]);
    $this->post($wrongHash, ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertRedirect('/account/forgot-password');
    expect(Hash::check('secret-pass-1', $customer->refresh()->password))->toBeTrue();
});

test('a reset link cannot change a customer of another store', function () {
    Notification::fake();
    accountShop();
    $other = Store::factory()->create(['slug' => 'other', 'name' => 'Other Shop']);
    app(StorefrontProvisioner::class)->ensure($other);
    $theirs = Customer::create(['store_id' => $other->id, 'first_name' => 'Xan', 'email' => 'x@example.com', 'password' => 'their-pass-123', 'account_created_at' => now()]);

    // A valid link for the other store's shopper, opened on Acme's address.
    $this->get(resetLink($theirs))->assertRedirect('/account/forgot-password');
    $this->post(resetLink($theirs), ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass']);
    expect(Hash::check('their-pass-123', $theirs->refresh()->password))->toBeTrue();
});

test('reset is unavailable when accounts are switched off', function () {
    accountShop(['customer_accounts' => 'off']);

    $this->post(ACCT.'/account/forgot-password', ['email' => 'asha@example.com'])->assertNotFound();
});
