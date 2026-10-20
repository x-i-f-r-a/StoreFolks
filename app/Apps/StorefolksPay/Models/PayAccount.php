<?php

namespace App\Apps\StorefolksPay\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class PayAccount extends Model
{
    use BelongsToStore;

    protected $table = 'storefolks_pay_accounts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['email_verified' => 'boolean'];
    }

    /** Cashfree has approved the business, so it can take payments. */
    public function canTakePayments(): bool
    {
        return $this->kyc_status === 'MIN_KYC_APPROVED' || $this->onboarding_status === 'ACTIVE';
    }

    /**
     * Take in what Cashfree reports: either a status response (with product_status) or a webhook's onboarding_status.
     *
     * @param  array<string, mixed>  $status
     */
    public function absorb(array $status): void
    {
        $kyc = collect($status['product_status'] ?? [])->pluck('product_min_kyc_status')->filter()->first();
        $onboarding = isset($status['onboarding_status']) ? strtoupper(str_replace(' ', '_', (string) $status['onboarding_status'])) : null;

        $this->forceFill(array_filter([
            'onboarding_status' => $onboarding === 'EMAIL_VERIFIED' ? null : $onboarding,
            'email_verified' => isset($status['onboarding_status']) ? ($onboarding !== 'CREATED' ? true : $this->email_verified) : null,
            'kyc_status' => $kyc,
        ], fn ($v) => $v !== null))->save();
    }

    public function stage(): string
    {
        return match (true) {
            $this->canTakePayments() => 'active',
            $this->onboarding_status === 'REJECTED' || $this->kyc_status === 'MIN_KYC_REJECTED' => 'rejected',
            $this->onboarding_status === 'SUSPENDED' => 'suspended',
            $this->kyc_status === 'MIN_KYC_SUBMITTED' => 'review',
            default => 'kyc',
        };
    }
}
