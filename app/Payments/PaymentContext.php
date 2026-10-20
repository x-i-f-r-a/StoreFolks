<?php

namespace App\Payments;

/** What is known about an order when deciding which cash-type payment methods apply. Money is paise; every part but the subtotal may be unknown. */
final class PaymentContext
{
    /** @param array<int, int> $productIds */
    public function __construct(
        public readonly int $subtotal,
        public readonly ?string $state = null,
        public readonly ?string $pincode = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly array $productIds = [],
    ) {}
}
