<?php

namespace App\Payments;

/** @param string $reference The provider's id for the payment, kept on the order. */
final class PaymentStart
{
    public function __construct(public readonly string $url, public readonly string $reference) {}
}
