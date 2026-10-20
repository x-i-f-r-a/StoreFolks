<?php

namespace App\Apps\OrderEmails;

use App\Mail\Store\CartReminder;
use App\Models\Cart;
use App\Models\Store;
use App\Platform\Apps\AppInstaller;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Mail;

/**
 * The one-time "you left something in your cart" email, for stores that switched it on. A cart qualifies when the shopper gave an
 * email at checkout, has been quiet for a couple of hours (but less than three days), and never became an order or got a reminder.
 */
class CartReminders
{
    private const QUIET_HOURS = 2;

    private const GIVE_UP_DAYS = 3;

    public function __construct(private AppInstaller $settings, private CurrentStore $current) {}

    /** @return int How many reminders were queued. */
    public function sendDue(): int
    {
        $sent = 0;

        Store::query()->where('status', 'active')->each(function (Store $store) use (&$sent) {
            if ($this->settings->setting($store, 'order-emails', 'abandoned_cart_reminder', false)) {
                $sent += $this->sendFor($store);
            }
        });

        return $sent;
    }

    public function sendFor(Store $store): int
    {
        $this->current->set($store);

        $carts = Cart::query()->abandoned()
            ->whereNull('reminded_at')->whereNull('recovered_at')->whereNotNull('email')
            ->where('last_activity_at', '<', now()->subHours(self::QUIET_HOURS))
            ->where('last_activity_at', '>', now()->subDays(self::GIVE_UP_DAYS))
            ->limit(200)->get();

        foreach ($carts as $cart) {
            // Marked first: a mail server hiccup must never turn into a second email later.
            $cart->forceFill(['reminded_at' => now()])->save();

            if (! filter_var($cart->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            try {
                Mail::to($cart->email)->queue(new CartReminder($store, $cart));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $carts->count();
    }
}
