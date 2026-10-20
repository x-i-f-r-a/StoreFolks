<?php

namespace App\Storefront;

use App\Models\Store;

/**
 * What a brand-new store shows before the merchant edits anything. It holds
 * no invented reviews or policy promises, only neutral structure and prompts.
 */
class StarterContent
{
    /** @return array<string, mixed> */
    public static function regions(Store $store): array
    {
        return [
            'announcement_bar' => [
                'id' => 'announcement_bar',
                'type' => 'announcement_bar',
                'variant' => 'rotating',
                'props' => ['messages' => []],
                'style' => ['background' => 'dark'],
                'visibility' => ['mobile' => true, 'desktop' => true],
            ],
            'header' => [
                'id' => 'header',
                'type' => 'header',
                'variant' => 'classic',
                'props' => [
                    'logoText' => $store->name,
                    'links' => [
                        ['label' => 'Home', 'link' => ['kind' => 'home']],
                    ],
                ],
                'style' => [],
                'visibility' => ['mobile' => true, 'desktop' => true],
            ],
            'footer' => [
                'id' => 'footer',
                'type' => 'footer',
                'variant' => 'simple',
                'props' => [
                    'about' => '',
                    'links' => [],
                    'social' => [],
                    'copyright' => '© '.date('Y').' '.$store->name,
                ],
                'style' => ['background' => 'subtle'],
                'visibility' => ['mobile' => true, 'desktop' => true],
            ],
        ];
    }

    /** @return array{schemaVersion: int, sections: array<int, array<string, mixed>>} */
    public static function home(Store $store): array
    {
        $section = fn (string $id, string $type, string $variant, array $props, array $style = []) => [
            'id' => $id,
            'type' => $type,
            'variant' => $variant,
            'props' => $props,
            'style' => $style,
            'visibility' => ['mobile' => true, 'desktop' => true],
        ];

        return [
            'schemaVersion' => PageSchema::VERSION,
            'sections' => [
                $section('hero1', 'hero', 'split', [
                    'eyebrow' => 'Welcome',
                    'heading' => $store->name,
                    'subheading' => 'Discover our latest products, made with care.',
                    'image' => ['placeholder' => 'hero'],
                    'cta' => ['label' => 'Shop now', 'link' => ['kind' => 'home']],
                ], ['background' => 'subtle']),
                $section('trust1', 'trust_badges', 'row', [
                    'items' => [
                        ['icon' => 'truck', 'title' => 'Delivered to your door', 'text' => 'Shipping across India'],
                        ['icon' => 'shield', 'title' => 'Secure checkout', 'text' => 'Your details stay private'],
                        ['icon' => 'support', 'title' => 'We are here to help', 'text' => 'Reach us any time'],
                    ],
                ]),
                $section('products1', 'product_grid', 'grid', [
                    'heading' => 'New arrivals',
                    'subheading' => '',
                    'source' => 'newest',
                    'limit' => 8,
                ]),
                $section('story1', 'image_text', 'left', [
                    'eyebrow' => 'Our story',
                    'heading' => 'Who we are',
                    'body' => 'A small team that cares about what we sell and how it reaches you. Thank you for shopping with us.',
                    'image' => ['placeholder' => 'story'],
                ], ['background' => 'subtle']),
            ],
        ];
    }

    /**
     * Templates for the commerce pages. Each holds its essential section; the
     * merchant can add more around it.
     *
     * @return array{schemaVersion: int, sections: array<int, array<string, mixed>>}
     */
    public static function system(string $pageType): array
    {
        $section = fn (string $id, string $type, string $variant, array $props = [], array $style = []) => [
            'id' => $id, 'type' => $type, 'variant' => $variant, 'props' => $props, 'style' => $style,
            'visibility' => ['mobile' => true, 'desktop' => true],
        ];

        $sections = match ($pageType) {
            'product' => [
                $section('main', 'product_main', 'gallery_left'),
                $section('related', 'product_grid', 'carousel', ['heading' => 'You may also like', 'source' => 'related', 'limit' => 8], ['background' => 'subtle']),
            ],
            'category' => [$section('listing', 'product_listing', 'grid')],
            'cart' => [$section('cart', 'cart_view', 'page')],
            'checkout' => [$section('checkout', 'checkout_form', 'split')],
            'order_status' => [$section('status', 'order_status', 'simple')],
            'login' => [$section('auth', 'customer_auth', 'split', ['image' => ['placeholder' => 'hero']])],
            'account' => [$section('account', 'account_area', 'sidebar')],
            default => [],
        };

        return ['schemaVersion' => PageSchema::VERSION, 'sections' => $sections];
    }
}
