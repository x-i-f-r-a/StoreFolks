<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Storefront\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LocaleSettingsController extends Controller
{
    public function edit(Request $request, Locale $locale): Response
    {
        $on = $locale->enabled($request->attributes->get('store'));

        return Inertia::render('settings/locale', [
            'languages' => array_map(fn ($code, $name) => ['code' => $code, 'name' => $name], array_keys(Locale::LANGUAGES), Locale::LANGUAGES),
            'enabledLanguages' => $on['languages'],
            'currencies' => collect(Locale::CURRENCIES)->except('INR')->map(fn ($symbol, $code) => ['code' => $code, 'symbol' => $symbol])->values()->all(),
            'enabledCurrencies' => collect($on['currencies'])->map(fn ($rate, $code) => ['code' => $code, 'inr_per_unit' => $rate])->values()->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'languages' => ['present', 'array', 'max:9'],
            'languages.*' => ['string', Rule::in(array_keys(Locale::LANGUAGES))],
            'currencies' => ['present', 'array', 'max:7'],
            'currencies.*.code' => ['required', 'distinct', Rule::in(array_keys(Locale::CURRENCIES)), 'not_in:INR'],
            'currencies.*.inr_per_unit' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ], [
            'currencies.*.inr_per_unit.required' => 'Enter what one unit is worth in rupees.',
            'currencies.*.inr_per_unit.gt' => 'The rate must be more than zero.',
        ]);

        $request->attributes->get('store')->updateSettings(['locale' => [
            'languages' => array_values(array_diff($data['languages'], ['en'])),
            'currencies' => array_map(fn ($c) => ['code' => $c['code'], 'inr_per_unit' => round((float) $c['inr_per_unit'], 4)], $data['currencies']),
        ]]);

        return back()->toast('Language and currency settings saved.');
    }
}
