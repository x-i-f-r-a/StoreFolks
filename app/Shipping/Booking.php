<?php

namespace App\Shipping;

/** What a courier returns for a booked shipment. */
final class Booking
{
    public function __construct(
        public readonly string $company,
        public readonly string $awb,
        public readonly ?string $trackingUrl,
        public readonly ?string $labelUrl,
        /** The courier's own id for the shipment, when it has one besides the AWB. */
        public readonly ?string $reference = null,
    ) {}
}
