<?php

namespace App\Storefront;

/**
 * Design tokens: the only styling a section can reach. Sections choose from
 * presets (surface, subtle, brand, dark) and never hold raw colours. Besides
 * colours and fonts, tokens also set the character of a whole theme: how
 * product cards look, how buttons are shaped, how airy the layout is.
 */
class ThemeTokens
{
    /** Allowed values for the choice-type tokens. */
    public const CHOICES = [
        'radius' => ['none', 'sm', 'md', 'lg', 'full'],
        'button' => ['solid', 'outline', 'pill', 'underline'],
        'card' => ['plain', 'bordered', 'elevated', 'overlay'],
        'ratio' => ['portrait', 'square', 'landscape', 'tall'],
        'density' => ['compact', 'normal', 'roomy'],
        'container' => ['normal', 'wide', 'full'],
        'headingCase' => ['normal', 'uppercase'],
        'headingWeight' => ['medium', 'semibold', 'bold', 'black'],
        // Product cards, the same everywhere a product is listed.
        'cardAlign' => ['left', 'center'],
        'cardLabel' => ['show', 'hide'],
        'cardBadges' => ['show', 'hide'],
        'quickAdd' => ['show', 'hide'],
        'cardHover' => ['swap', 'zoom', 'none'],
    ];

    /** @return array<string, string> */
    public static function defaults(): array
    {
        return [
            'brand' => '#c9421d',
            'brandContrast' => '#ffffff',
            'surface' => '#ffffff',
            'subtle' => '#f6f3ee',
            'ink' => '#1b1a22',
            'muted' => '#6b6878',
            'dark' => '#1b1a22',
            'darkInk' => '#f6f3ee',
            'radius' => 'md',
            'button' => 'solid',
            'headingFont' => 'inter',
            'bodyFont' => 'inter',
            'card' => 'plain',
            'ratio' => 'portrait',
            'density' => 'normal',
            'container' => 'normal',
            'headingCase' => 'normal',
            'headingWeight' => 'bold',
            'cardAlign' => 'left',
            'cardLabel' => 'show',
            'cardBadges' => 'show',
            'quickAdd' => 'show',
            'cardHover' => 'swap',
        ];
    }

    /**
     * Merge stored tokens over defaults, dropping anything invalid.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, string>
     */
    public static function resolve(?array $stored): array
    {
        $tokens = self::defaults();

        foreach ($stored ?? [] as $key => $value) {
            if (! array_key_exists($key, $tokens) || ! is_string($value)) {
                continue;
            }

            $valid = match (true) {
                isset(self::CHOICES[$key]) => in_array($value, self::CHOICES[$key], true),
                $key === 'headingFont', $key === 'bodyFont' => FontCatalog::has($value),
                default => (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $value),
            };

            if ($valid) {
                $tokens[$key] = $value;
            }
        }

        return $tokens;
    }
}
