<?php

namespace App\Http\Controllers;

use App\Billing\Billing;
use App\Billing\BillingFailed;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as PlainResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The merchant's plan with the platform: see it, pick one, pay on Razorpay's page, cancel. */
class BillingController extends Controller
{
    public function __construct(private Billing $billing) {}

    public function show(Request $request): Response
    {
        $store = $request->attributes->get('store');

        return Inertia::render('settings/billing', [
            'subscription' => $this->billing->summary($store),
            'limits' => $this->billing->limits($store),
            'usage' => $this->billing->usage($store),
            'plans' => collect(Billing::plans())->map(fn ($p, $key) => ['key' => $key] + $p)->values(),
            'gst' => (int) config('storefolks.billing.gst_percent'),
            'trialDays' => (int) config('storefolks.billing.trial_days'),
            'available' => Billing::configured(),
            'yearlyMonths' => (int) config('storefolks.billing.yearly_months'),
        ]);
    }

    public function subscribe(Request $request)
    {
        $d = $request->validate(['plan' => ['required', Rule::in(array_keys(Billing::plans()))], 'period' => ['required', Rule::in(['monthly', 'yearly'])]]);

        try {
            $url = $this->billing->subscribe($request->attributes->get('store'), $d['plan'], $d['period'], $request->user());
        } catch (BillingFailed $e) {
            throw ValidationException::withMessages(['plan' => $e->getMessage()]);
        }

        // Razorpay's own page, outside this app.
        return Inertia::location($url);
    }

    public function cancel(Request $request): RedirectResponse
    {
        try {
            $this->billing->cancel($request->attributes->get('store'));
        } catch (BillingFailed $e) {
            return back()->toast($e->getMessage(), 'error');
        }

        return back()->toast('Your plan will not renew. It stays active until the end of the period you paid for.');
    }

    public function refresh(Request $request): RedirectResponse
    {
        try {
            $s = $this->billing->refresh($request->attributes->get('store'));
        } catch (BillingFailed $e) {
            return back()->toast($e->getMessage(), 'error');
        }

        return back()->toast($s->status === 'active' ? 'Your plan is active.' : 'Status updated.');
    }

    /** Razorpay tells us when a payment, renewal or cancellation happens. The signature proves it came from them. */
    public function webhook(Request $request): PlainResponse
    {
        return response('', $this->billing->webhook($request->getContent(), $request->header('X-Razorpay-Signature')) ? 200 : 400);
    }
}
