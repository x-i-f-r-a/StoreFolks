<?php

namespace App\Apps\OrderEmails;

use App\Apps\OrderEmails\Listeners\SendOrderEmails;
use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderFulfilled;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderRefunded;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Console\Scheduling\Schedule;

/** Turns order events into emails. The platform only knows this class through app.json. */
class OrderEmailsApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->listen(OrderPlaced::class, SendOrderEmails::class, 'handleOrderPlaced');
        $app->listen(OrderFulfilled::class, SendOrderEmails::class, 'handleOrderFulfilled');
        $app->listen(OrderCancelled::class, SendOrderEmails::class, 'handleOrderCancelled');
        $app->listen(OrderRefunded::class, SendOrderEmails::class, 'handleOrderRefunded');

        // Off until the merchant switches it on in the app's settings.
        $app->schedule(fn (Schedule $s) => $s->call(fn () => app(CartReminders::class)->sendDue())->name('carts:send-reminders')->hourly()->withoutOverlapping());
    }
}
