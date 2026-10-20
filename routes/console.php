<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(\App\Payments\PaymentFlow::class)->expireUnpaid())->name('payments:expire-unpaid')->everyTenMinutes()->withoutOverlapping();

Schedule::call(fn () => app(\App\Shipping\ShippingFlow::class)->sync())->name('shipping:track')->everyTwoHours()->withoutOverlapping();
