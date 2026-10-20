<?php

namespace App\Http\Controllers\Storefront;

use App\Storefront\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends StorefrontBase
{
    /** Remember the shopper's language and currency for a year. Anything the store does not offer is ignored. */
    public function __invoke(Request $request, Locale $locale): RedirectResponse
    {
        $data = $request->validate(['language' => ['nullable', 'string', 'max:5'], 'currency' => ['nullable', 'string', 'max:3']]);
        $on = $locale->enabled($this->store($request));

        if (in_array($data['language'] ?? null, $on['languages'], true)) {
            cookie()->queue(Locale::LANGUAGE_COOKIE, $data['language'], 60 * 24 * 365);
        }

        if (($data['currency'] ?? null) === 'INR' || isset($on['currencies'][$data['currency'] ?? ''])) {
            cookie()->queue(Locale::CURRENCY_COOKIE, $data['currency'], 60 * 24 * 365);
        }

        return back();
    }
}
