<?php

namespace App\Apps\StorefolksPay;

use App\Apps\Cashfree\CashfreeGateway;
use App\Apps\StorefolksPay\Models\PayAccount;
use App\Models\Store;
use Illuminate\Http\Request;

/**
 * The Cashfree payment flow, sent as the store's own sub-merchant: our partner key plus the store's merchant id
 * instead of the merchant's keys. Cashfree settles the merchant directly; this class never touches the money.
 */
class StorefolksPayGateway extends CashfreeGateway
{
    protected string $appId = 'storefolks-pay';

    public function ready(Store $store): bool
    {
        return PartnerApi::configured() && (bool) $this->account($store)?->canTakePayments();
    }

    protected function gatewayId(): string
    {
        return 'storefolks_pay';
    }

    protected function live(Store $store): bool
    {
        return PartnerApi::live();
    }

    protected function headers(Store $store): array
    {
        return [
            'x-partner-apikey' => (string) config('storefolks.pay.partner_api_key'),
            'x-partner-merchantid' => (string) $this->account($store)?->merchant_id,
        ];
    }

    /** Partner webhooks arrive at one address for every store (see PayWebhookController), not here. */
    public function webhookReference(Request $request, Store $store): ?string
    {
        return null;
    }

    private function account(Store $store): ?PayAccount
    {
        return PayAccount::query()->withoutGlobalScopes()->where('store_id', $store->id)->first();
    }
}
