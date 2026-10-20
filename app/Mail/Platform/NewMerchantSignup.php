<?php

namespace App\Mail\Platform;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Internal alert to the platform team: someone just created an account. */
class NewMerchantSignup extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New sign-up: '.$this->user->name);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.platform.new-signup', with: [
            'user' => $this->user,
            'totalUsers' => User::query()->count(),
        ]);
    }
}
