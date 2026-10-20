<?php

namespace App\Payments;

/** An offline payment method's answer for one order: usable or not (with the reason shown to the shopper), its fee and a line of help. */
final class PaymentOffer
{
    public function __construct(
        public readonly bool $available,
        public readonly int $fee = 0,
        public readonly ?string $reason = null,
        public readonly ?string $note = null,
        public readonly ?string $label = null,
    ) {}
}
