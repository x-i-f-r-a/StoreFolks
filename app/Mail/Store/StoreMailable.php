<?php

namespace App\Mail\Store;

use App\Domains\StoreResolver;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Support\Media;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every email a store sends to its shoppers. The sender name, logo, colour, address and
 * reply-to are the merchant's; the platform's name never appears (zero platform branding rule).
 * The technical From address stays our verified sending domain so mail is delivered, not spam-binned.
 */
abstract class StoreMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Store $store) {}

    abstract protected function subjectLine(): string;

    abstract protected function template(): string;

    /** @return array<string, mixed> */
    abstract protected function data(): array;

    public function envelope(): Envelope
    {
        $replyTo = $this->contactEmail();

        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->store->name),
            replyTo: $replyTo ? [new Address($replyTo, $this->store->name)] : [],
            subject: $this->subjectLine(),
        );
    }

    public function content(): Content
    {
        return new Content(view: $this->template(), with: ['brand' => $this->brand()] + $this->data());
    }

    /** Where shoppers' replies go: the order alert address the merchant set, else the owner's email. */
    protected function contactEmail(): ?string
    {
        return $this->store->setting('order_notification_email') ?: $this->store->owner?->email;
    }

    /** @return array{name: string, logo: ?string, color: string, url: string, address: string, phone: ?string, email: ?string} */
    protected function brand(): array
    {
        $theme = StoreTheme::query()->withoutGlobalScopes()->where('store_id', $this->store->id)->first();
        $logo = $theme?->regions['header']['props']['logo']['path'] ?? null;
        $color = $theme?->tokens['brand'] ?? '#111827';

        return [
            'name' => $this->store->name,
            'logo' => is_string($logo) && str_starts_with($logo, "stores/{$this->store->id}/") ? Media::url($logo) : null,
            'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) $color) ? $color : '#111827',
            'url' => $this->storeUrl(),
            'address' => collect([$this->store->address_line, $this->store->city, trim(($this->store->state ?? '').' '.($this->store->pincode ?? ''))])->filter()->implode(', '),
            'phone' => $this->store->phone,
            'email' => $this->contactEmail(),
        ];
    }

    protected function storeUrl(string $path = ''): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.app(StoreResolver::class)->canonicalHost($this->store).$path;
    }

    public static function inr(int $paise): string
    {
        return '₹'.number_format($paise / 100, 2);
    }
}
