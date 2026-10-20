<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StoreSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $store = $request->attributes->get('store');
        $home = Page::query()->where('type', 'home')->first();

        return Inertia::render('settings/store', [
            'details' => $store->only(['name', 'phone', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode']),
            'preferences' => [
                'prices_include_tax' => (bool) $store->setting('prices_include_tax'),
                'default_gst_rate' => (int) $store->setting('default_gst_rate'),
                'invoice_prefix' => $store->setting('invoice_prefix'),
                'order_notification_email' => $store->setting('order_notification_email'),
                'low_stock_threshold' => (int) $store->setting('low_stock_threshold'),
            ],
            'states' => config('storefolks.states'),
            'gstRates' => config('storefolks.gst_rates'),
            'domain' => $store->domain(),
            'search' => [
                'home_title' => $home?->seo_title ?? '',
                'home_description' => $home?->seo_description ?? '',
                'google_site_verification' => $store->setting('google_site_verification') ?? '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $store = $request->attributes->get('store');
        $request->merge(['gstin' => $request->filled('gstin') ? strtoupper(trim((string) $request->input('gstin'))) : null]);

        // Merchants often paste Google's whole <meta> tag; keep only the code inside it.
        if (preg_match('/content=["\']([^"\']+)["\']/', (string) $request->input('google_site_verification'), $m)) {
            $request->merge(['google_site_verification' => $m[1]]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'legal_name' => ['nullable', 'string', 'max:120'],
            'gstin' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address_line' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', Rule::in(config('storefolks.states'))],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],

            'prices_include_tax' => ['boolean'],
            'default_gst_rate' => ['required', Rule::in(config('storefolks.gst_rates'))],
            'invoice_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\/]*$/'],
            'order_notification_email' => ['nullable', 'email', 'max:255'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],

            'home_title' => ['nullable', 'string', 'max:70'],
            'home_description' => ['nullable', 'string', 'max:320'],
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ], [
            'google_site_verification.regex' => 'Paste the code from Google Search Console, or the whole meta tag.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'pincode.regex' => 'Enter a valid 6-digit PIN code.',
        ]);

        $store->fill(collect($data)->only(['name', 'phone', 'legal_name', 'gstin', 'address_line', 'city', 'state', 'pincode'])->all());
        $store->updateSettings([
            'prices_include_tax' => (bool) $data['prices_include_tax'],
            'default_gst_rate' => (int) $data['default_gst_rate'],
            'invoice_prefix' => $data['invoice_prefix'] ?? '',
            'order_notification_email' => $data['order_notification_email'] ?? null,
            'low_stock_threshold' => (int) $data['low_stock_threshold'],
            'google_site_verification' => $data['google_site_verification'] ?? null,
        ]);

        Page::query()->where('type', 'home')->first()?->update([
            'seo_title' => $data['home_title'] ?? null,
            'seo_description' => $data['home_description'] ?? null,
        ]);

        return back()->toast('Store settings saved.');
    }
}
