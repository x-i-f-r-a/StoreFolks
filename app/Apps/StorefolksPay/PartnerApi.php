<?php

namespace App\Apps\StorefolksPay;

use App\Payments\PaymentFailed;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Cashfree's partner (Embedded Payments) API: create a sub-merchant for a store, read its status, and get the
 * link where the merchant finishes KYC. Authenticated with the platform's partner key, kept in the server's environment.
 */
class PartnerApi
{
    public static function configured(): bool
    {
        return filled(config('storefolks.pay.partner_api_key'));
    }

    public static function live(): bool
    {
        return config('storefolks.pay.mode') === 'live';
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function createMerchant(array $body): array
    {
        return $this->send($this->http()->post($this->base().'/merchants', $body), 'create');
    }

    /** @return array<string, mixed> */
    public function status(string $merchantId): array
    {
        return $this->send($this->http()->get($this->base().'/merchants/'.$merchantId), 'status');
    }

    /** A one-hour link to embed in the dashboard so the merchant can finish KYC. */
    public function onboardingLink(string $merchantId, string $returnUrl): string
    {
        $link = $this->send($this->http()->post($this->base()."/merchants/$merchantId/onboarding_link", ['type' => 'account_onboarding', 'return_url' => $returnUrl]), 'link');

        return (string) ($link['onboarding_link'] ?? throw new PaymentFailed('Cashfree did not return a verification link. Please try again.'));
    }

    private function base(): string
    {
        return self::live() ? 'https://api.cashfree.com/partners' : 'https://api-sandbox.cashfree.com/partners';
    }

    private function http(): PendingRequest
    {
        return Http::withHeaders(['x-partner-apikey' => (string) config('storefolks.pay.partner_api_key'), 'x-api-version' => '2023-01-01'])
            ->acceptJson()->asJson()->timeout(20);
    }

    /** @return array<string, mixed> */
    private function send($response, string $step): array
    {
        if ($response->successful()) {
            return (array) $response->json();
        }

        report(new \RuntimeException("Cashfree partner $step failed: HTTP {$response->status()} ".$response->json('code', '').' '.$response->json('message', '')));

        throw new PaymentFailed(match (true) {
            $response->status() === 409 && $step === 'create' => 'Cashfree already has an account with this email. Use a different email, or contact us to link it.',
            $response->status() === 409 => 'Your payment account is already verified.',
            in_array($response->status(), [400, 422], true) => 'Cashfree did not accept those details'.($response->json('message') ? ': '.$response->json('message') : '').'. Please check them.',
            default => 'We could not reach our payment partner. Please try again in a moment.',
        });
    }
}
