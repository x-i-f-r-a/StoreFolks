<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $store = $request->attributes->get('store');

        return Inertia::render('settings/payments', [
            'cod' => [
                'enabled' => (bool) $store->setting('cod_enabled'),
                'fee' => (int) $store->setting('cod_fee'),
            ],
            'customerAccounts' => $store->setting('customer_accounts'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            // Cash on delivery is managed in its own app now; these still work for older callers.
            'cod_enabled' => ['sometimes', 'boolean'],
            'cod_fee' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'customer_accounts' => ['required', 'in:optional,required,off'],
        ]);

        $request->attributes->get('store')->updateSettings($data);

        return back()->toast('Payment settings saved.');
    }
}
