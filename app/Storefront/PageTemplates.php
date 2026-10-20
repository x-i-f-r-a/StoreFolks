<?php

namespace App\Storefront;

use App\Models\Store;

/**
 * Starting points for new content pages. Policy pages are only skeletons with
 * prompts: they are not legal advice and every one says so until edited.
 */
class PageTemplates
{
    /** @return array<string, string> key => label */
    public static function options(): array
    {
        return [
            'blank' => 'Blank page',
            'about' => 'About us',
            'contact' => 'Contact us',
            'shipping' => 'Shipping policy',
            'returns' => 'Returns and refunds',
            'privacy' => 'Privacy policy',
            'terms' => 'Terms of service',
        ];
    }

    /** @return array{schemaVersion: int, sections: array<int, array<string, mixed>>} */
    public static function build(string $key, Store $store): array
    {
        $title = self::options()[$key] ?? 'New page';
        $review = 'Review and edit this text so it matches how your business works before publishing. It is a starting point, not legal advice.';

        $body = match ($key) {
            'about' => "Tell customers who you are.\n\nShare your story: why you started, what you make and what makes it special.",
            'contact' => "We would love to hear from you.\n\n".($store->phone ? "Call or WhatsApp: {$store->phone}\n" : '').($store->owner?->email ? "Email: {$store->owner->email}\n" : '').'Add your address, working hours and how quickly you reply.',
            'shipping' => "Where you deliver, how long it takes and what it costs.\n\n{$review}",
            'returns' => "How long customers have to return an item, the condition it must be in, and how refunds are paid.\n\n{$review}",
            'privacy' => "What information you collect (name, phone, address, order details), why you collect it, and who it is shared with (for example delivery partners and payment providers).\n\n{$review}",
            'terms' => "The rules for using your store and placing orders.\n\n{$review}",
            default => 'Write something here.',
        };

        return [
            'schemaVersion' => PageSchema::VERSION,
            'sections' => [[
                'id' => 'text1',
                'type' => 'rich_text',
                'variant' => 'narrow',
                'props' => ['heading' => $key === 'blank' ? 'New page' : $title, 'body' => $body],
                'style' => [],
                'visibility' => ['mobile' => true, 'desktop' => true],
            ]],
        ];
    }
}
