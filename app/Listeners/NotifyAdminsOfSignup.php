<?php

namespace App\Listeners;

use App\Mail\Platform\NewMerchantSignup;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

/** Emails the platform's super admins (SUPERADMIN_EMAIL, comma separated) when someone signs up. */
class NotifyAdminsOfSignup
{
    public function handle(Registered $event): void
    {
        $admins = config('storefolks.admin_emails', []);

        if (! $event->user instanceof User || $admins === []) {
            return;
        }

        try {
            Mail::to($admins)->queue(new NewMerchantSignup($event->user));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
