<?php

namespace App\Apps\OrderEmails\Listeners;

use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderFulfilled;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderRefunded;
use App\Mail\Store\NewOrderAlert;
use App\Mail\Store\OrderCancelled as OrderCancelledMail;
use App\Mail\Store\OrderConfirmation;
use App\Mail\Store\OrderRefunded as OrderRefundedMail;
use App\Mail\Store\OrderShipped;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Turns order events into emails. Mail is queued, so a slow or failing mail server can never
 * hold up checkout or an admin action; a failure is reported and the order carries on.
 */
class SendOrderEmails
{
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order;

        if ($event->notifyCustomer) {
            $this->send($order->email, new OrderConfirmation($order));
        }

        // The merchant hears about orders that came from the store, not the ones they typed in themselves.
        if ($order->source !== 'admin') {
            $store = $order->store;
            $this->send($store->setting('order_notification_email') ?: $store->owner?->email, new NewOrderAlert($order));
        }
    }

    public function handleOrderFulfilled(OrderFulfilled $event): void
    {
        if ($event->notifyCustomer) {
            $this->send($event->order->email, new OrderShipped($event->order, $event->fulfillment));
        }
    }

    public function handleOrderCancelled(OrderCancelled $event): void
    {
        if ($event->notifyCustomer) {
            $this->send($event->order->email, new OrderCancelledMail($event->order));
        }
    }

    public function handleOrderRefunded(OrderRefunded $event): void
    {
        if ($event->notifyCustomer) {
            $this->send($event->order->email, new OrderRefundedMail($event->order, $event->refund));
        }
    }

    private function send(?string $to, Mailable $mail): void
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($to)->queue($mail);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
