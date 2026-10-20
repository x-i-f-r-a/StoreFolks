<?php

namespace App\Payments;

/** Where a payment stands, as the provider reports it. */
final class PaymentStatus
{
    private function __construct(public readonly string $state, public readonly ?string $txn = null) {}

    public static function paid(?string $txn = null): self
    {
        return new self('paid', $txn);
    }

    public static function pending(): self
    {
        return new self('pending');
    }

    public static function failed(): self
    {
        return new self('failed');
    }

    public function isPaid(): bool
    {
        return $this->state === 'paid';
    }
}
