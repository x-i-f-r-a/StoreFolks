<?php

namespace App\Billing;

/** The platform's Razorpay could not be reached or refused. The message is safe to show the merchant. */
class BillingFailed extends \RuntimeException {}
