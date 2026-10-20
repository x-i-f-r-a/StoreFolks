<?php

namespace App\Notifications\Storefront;

use App\Mail\Store\StoreMessage;
use App\Models\Customer;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Asks a shopper to confirm their email. Wording, sender and look are the store's, never the platform's. */
class VerifyCustomerEmail extends Notification
{
    public function __construct(private string $storeName, private string $host) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function url(Customer $notifiable): string
    {
        return URL::temporarySignedRoute('storefront.account.verify', now()->addDay(), [
            'storeHost' => $this->host, 'id' => $notifiable->id, 'hash' => sha1((string) $notifiable->email),
        ]);
    }

    public function toMail(Customer $notifiable): StoreMessage
    {
        return (new StoreMessage(
            $notifiable->store,
            "Confirm your email for {$this->storeName}",
            "Hi {$notifiable->first_name},",
            ["Please confirm your email address to finish setting up your {$this->storeName} account and see your past orders."],
            'Confirm email',
            $this->url($notifiable),
            ['If you did not create an account, you can ignore this message.'],
        ))->to($notifiable->email);
    }
}
