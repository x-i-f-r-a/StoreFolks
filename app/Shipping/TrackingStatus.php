<?php

namespace App\Shipping;

/** Where a shipment is, in our own words, plus the courier's latest line for the merchant. */
final class TrackingStatus
{
    public const STATES = ['booked', 'in_transit', 'out_for_delivery', 'delivered', 'returned'];

    public function __construct(public readonly string $state, public readonly ?string $note = null) {}

    public function isFinal(): bool
    {
        return in_array($this->state, ['delivered', 'returned'], true);
    }
}
