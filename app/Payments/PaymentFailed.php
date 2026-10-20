<?php

namespace App\Payments;

/** The provider could not be reached or refused the request. The message is safe to show. */
class PaymentFailed extends \RuntimeException {}
