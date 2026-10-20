<?php

namespace App\Mail\Platform;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A short message between the platform team and a developer. */
class PlatformNotice extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<int, string> $lines */
    public function __construct(public string $subjectText, public array $lines, public ?string $actionText = null, public ?string $actionUrl = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectText);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.platform.notice');
    }
}
