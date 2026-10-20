<?php

namespace App\Shipping;

use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\Store;

/**
 * What a shipping app provides. The order screen and the tracking job talk only to this, never to a
 * specific courier. Every method may throw ShippingFailed, whose message is safe to show a merchant.
 */
interface ShippingCarrier
{
    /** Ready for this store: the app is on and its keys and pickup address are saved. */
    public function ready(Store $store): bool;

    /** Create the shipment with the courier for these items and return what the courier gave back. */
    public function book(Order $order, Store $store, Parcel $parcel, int $sequence): Booking;

    /** Where the shipment stands now, from the courier. */
    public function track(Fulfillment $fulfillment, Store $store): TrackingStatus;
}
