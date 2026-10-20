<?php

namespace App\Notifications\Storefront;

use App\Mail\Store\StoreMessage;
use App\Models\Customer;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Lets a shopper choose a new password. Wording, sender and look are the store's, never the platform's.
 *
 * The link is signed and expires in an hour. It carries a fingerprint of the current password, so it
 * stops working as soon as the password changes: each link can be used once.
 */
class ResetCustomerPassword extends Notification
{
    public function __construct(private string $storeName, private string $host) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function fingerprint(Customer $customer): string
    {
        return sha1((string) $customer->password);
    }

    public function url(Customer $notifiable): string
    {
        return URL::temporarySignedRoute('storefront.account.reset', now()->addHour(), [
            'storeHost' => $this->host, 'id' => $notifiable->id, 'hash' => self::fingerprint($notifiable),
        ]);
    }

    public function toMail(Customer $notifiable): StoreMessage
    {
        return (new StoreMessage(
            $notifiable->store,
            "Reset your {$this->storeName} password",
            "Hi {$notifiable->first_name},",
            ["Someone asked to reset the password for your {$this->storeName} account. Use the button below to choose a new one. The link works for one hour."],
            'Choose a new password',
            $this->url($notifiable),
            ['If this was not you, you can ignore this message. Your password stays the same.'],
        ))->to($notifiable->email);
    }
}
