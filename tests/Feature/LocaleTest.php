<?php

use App\Storefront\Locale;

// Shared helpers (shop) come from StorefrontCommerceTest.

function localeShop(array $locale = []): void
{
    $store = shop();
    $store->updateSettings(['locale' => $locale + ['languages' => ['hi', 'ta'], 'currencies' => [['code' => 'USD', 'inr_per_unit' => 80]]]]);
}

test('a store with nothing turned on is English and rupees, with no pickers', function () {
    shop();

    $this->get(HOST.'/')->assertInertia(fn ($p) => $p
        ->where('locale.language', 'en')->where('locale.currency.code', 'INR')->where('locale.languages', [])->where('locale.currencies', []));
});

test('shoppers can switch to a language and currency the store offers, and it is remembered', function () {
    localeShop();

    $this->get(HOST.'/')->assertInertia(fn ($p) => $p
        ->where('locale.language', 'en')->has('locale.languages', 3)->has('locale.currencies', 2));

    $this->post(HOST.'/locale', ['language' => 'hi', 'currency' => 'USD'])->assertRedirect()->assertCookie('sf_lang', 'hi')->assertCookie('sf_cur', 'USD');

    // The browser sends the cookies back on its next visit.
    $this->withCookies(['sf_lang' => 'hi', 'sf_cur' => 'USD'])->get(HOST.'/')->assertInertia(fn ($p) => $p
        ->where('locale.language', 'hi')->where('locale.strings.Add to cart', 'कार्ट में जोड़ें')
        ->where('locale.currency.code', 'USD')->where('locale.currency.perRupee', 1 / 80));
});

test('a language or currency the store has not turned on is ignored', function () {
    localeShop();

    $this->post(HOST.'/locale', ['language' => 'ml', 'currency' => 'EUR'])->assertRedirect()->assertCookieMissing('sf_lang')->assertCookieMissing('sf_cur');
    $this->post(HOST.'/locale', ['language' => '../../etc', 'currency' => 'XXX'])->assertRedirect()->assertCookieMissing('sf_lang');

    // Even a cookie set by hand cannot pick what the store has not offered.
    $this->withCookies(['sf_lang' => 'ml', 'sf_cur' => 'EUR'])->get(HOST.'/')->assertInertia(fn ($p) => $p->where('locale.language', 'en')->where('locale.currency.code', 'INR'));
});

test('every translation file is valid, covers only real wording and has no empty entries', function () {
    $english = array_keys(json_decode(file_get_contents(resource_path('lang/storefront/hi.json')), true));

    foreach (array_keys(Locale::LANGUAGES) as $code) {
        if ($code === 'en') {
            continue;
        }

        $strings = app(Locale::class)->strings($code);

        expect($strings)->not->toBeEmpty()->and(array_keys($strings))->toBe($english);
        foreach ($strings as $key => $value) {
            expect(trim($value))->not->toBe('', "$code is missing $key");
        }
    }
});

test('the merchant sets languages and currencies from settings, with checks on the rates', function () {
    $store = shop();
    actingAsOwner($this, $store);

    $this->get('/settings/locale')->assertOk()->assertInertia(fn ($p) => $p->component('settings/locale')->where('enabledLanguages', ['en']));

    $this->put('/settings/locale', ['languages' => ['en', 'hi'], 'currencies' => [['code' => 'USD', 'inr_per_unit' => '83.5']]])->assertRedirect();
    $store->refresh();
    expect($store->setting('locale'))->toBe(['languages' => ['hi'], 'currencies' => [['code' => 'USD', 'inr_per_unit' => 83.5]]]);

    foreach ([
        [['code' => 'INR', 'inr_per_unit' => 1]],
        [['code' => 'USD', 'inr_per_unit' => 0]],
        [['code' => 'USD', 'inr_per_unit' => 80], ['code' => 'USD', 'inr_per_unit' => 81]],
        [['code' => 'ZZZ', 'inr_per_unit' => 5]],
    ] as $bad) {
        $this->put('/settings/locale', ['languages' => [], 'currencies' => $bad])->assertSessionHasErrors();
    }
});
