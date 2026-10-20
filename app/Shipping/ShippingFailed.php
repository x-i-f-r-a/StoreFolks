<?php

namespace App\Shipping;

/** The courier could not be reached or refused the request. The message is safe to show. */
class ShippingFailed extends \RuntimeException {}
