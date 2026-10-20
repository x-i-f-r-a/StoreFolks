<?php

namespace App\Apps\StorefolksPay\Http;

use App\Apps\StorefolksPay\Models\PayAccount;
use App\Models\Order;
use App\Models\Store;
use App\Payments\PaymentFlow;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cashfree sends every sub-merchant's events to this one address (set in the Partner Dashboard, Developers, Webhooks).
 * The signature is checked with our partner key. Payment events only prompt us to ask Cashfree about the order,
 * which settles it from Cashfree's own answer; onboarding events update the store's KYC status.
 */
class PayWebhookController
{
    public function __invoke(Request $request, PaymentFlow $payments): Response
    {
        if (! $this->signed($request)) {
            return response('', 400);
        }

        $type = $request->json('type');

        if ($type === 'MERCHANT_ONBOARDING_STATUS') {
            $account = PayAccount::query()->withoutGlobalScopes()->where('merchant_id', $request->json('data.merchant_id'))->first();
            $account?->absorb(['onboarding_status' => $request->json('data.onboarding_status')]);
        }

        if ($type === 'PAYMENT_SUCCESS_WEBHOOK' && preg_match('/^sf(\d+)-(\d+)$/', (string) $request->json('data.order.order_id'), $m)) {
            $store = Store::query()->find((int) $m[1]);

            if ($store && PayAccount::query()->withoutGlobalScopes()->where('store_id', $store->id)->exists()) {
                app(CurrentStore::class)->set($store);
                $order = Order::query()->where('payment_method', 'storefolks_pay')->where('payment_reference', $request->json('data.order.order_id'))->first();

                if ($order) {
                    $payments->settle($order, $store);
                }
            }
        }

        return response('', 200);
    }

    private function signed(Request $request): bool
    {
        $key = (string) config('storefolks.pay.partner_api_key');
        $time = (string) $request->header('x-webhook-timestamp', $request->header('x-cashfree-timestamp'));
        $given = (string) $request->header('x-webhook-signature', $request->header('x-cashfree-signature'));

        if ($key === '' || $given === '') {
            return false;
        }

        // The payment docs sign timestamp + body; the onboarding docs show a dot between them. Accept the documented forms.
        foreach ([$time.$request->getContent(), $time.'.'.$request->getContent()] as $signed) {
            if (hash_equals(base64_encode(hash_hmac('sha256', $signed, $key, true)), $given)) {
                return true;
            }
        }

        return false;
    }
}
