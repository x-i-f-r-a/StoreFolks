<?php

namespace App\Storefront;

/**
 * Web fonts a theme may use. They load from Bunny Fonts (a privacy-friendly
 * Google Fonts mirror, no tracking) and only the two a store actually uses are
 * requested. "sans" and "serif" stay as system fonts for stores that predate
 * this list.
 */
class FontCatalog
{
    /**
     * key => [label, bunny slug (null = system font), weights, kind, css stack]
     *
     * @var array<string, array{label: string, slug: string|null, weights: string, kind: string, stack: string}>
     */
    public const FONTS = [
        'sans' => ['label' => 'System sans', 'slug' => null, 'weights' => '', 'kind' => 'sans', 'stack' => 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", sans-serif'],
        'serif' => ['label' => 'System serif', 'slug' => null, 'weights' => '', 'kind' => 'serif', 'stack' => 'ui-serif, Georgia, Cambria, "Times New Roman", serif'],
        'inter' => ['label' => 'Inter', 'slug' => 'inter', 'weights' => '400,500,600,700,800', 'kind' => 'sans', 'stack' => '"Inter", ui-sans-serif, system-ui, sans-serif'],
        'dm-sans' => ['label' => 'DM Sans', 'slug' => 'dm-sans', 'weights' => '400,500,600,700', 'kind' => 'sans', 'stack' => '"DM Sans", ui-sans-serif, system-ui, sans-serif'],
        'manrope' => ['label' => 'Manrope', 'slug' => 'manrope', 'weights' => '400,500,600,700,800', 'kind' => 'sans', 'stack' => '"Manrope", ui-sans-serif, system-ui, sans-serif'],
        'poppins' => ['label' => 'Poppins', 'slug' => 'poppins', 'weights' => '400,500,600,700', 'kind' => 'sans', 'stack' => '"Poppins", ui-sans-serif, system-ui, sans-serif'],
        'outfit' => ['label' => 'Outfit', 'slug' => 'outfit', 'weights' => '400,500,600,700', 'kind' => 'sans', 'stack' => '"Outfit", ui-sans-serif, system-ui, sans-serif'],
        'jost' => ['label' => 'Jost', 'slug' => 'jost', 'weights' => '400,500,600,700', 'kind' => 'sans', 'stack' => '"Jost", ui-sans-serif, system-ui, sans-serif'],
        'space-grotesk' => ['label' => 'Space Grotesk', 'slug' => 'space-grotesk', 'weights' => '400,500,600,700', 'kind' => 'sans', 'stack' => '"Space Grotesk", ui-sans-serif, system-ui, sans-serif'],
        'plus-jakarta-sans' => ['label' => 'Plus Jakarta Sans', 'slug' => 'plus-jakarta-sans', 'weights' => '400,500,600,700,800', 'kind' => 'sans', 'stack' => '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif'],
        'oswald' => ['label' => 'Oswald', 'slug' => 'oswald', 'weights' => '400,500,600,700', 'kind' => 'display', 'stack' => '"Oswald", Impact, ui-sans-serif, sans-serif'],
        'playfair-display' => ['label' => 'Playfair Display', 'slug' => 'playfair-display', 'weights' => '400,500,600,700', 'kind' => 'serif', 'stack' => '"Playfair Display", ui-serif, Georgia, serif'],
        'cormorant-garamond' => ['label' => 'Cormorant Garamond', 'slug' => 'cormorant-garamond', 'weights' => '400,500,600,700', 'kind' => 'serif', 'stack' => '"Cormorant Garamond", ui-serif, Georgia, serif'],
        'lora' => ['label' => 'Lora', 'slug' => 'lora', 'weights' => '400,500,600,700', 'kind' => 'serif', 'stack' => '"Lora", ui-serif, Georgia, serif'],
        'dm-serif-display' => ['label' => 'DM Serif Display', 'slug' => 'dm-serif-display', 'weights' => '400', 'kind' => 'serif', 'stack' => '"DM Serif Display", ui-serif, Georgia, serif'],
        'fraunces' => ['label' => 'Fraunces', 'slug' => 'fraunces', 'weights' => '400,500,600,700', 'kind' => 'serif', 'stack' => '"Fraunces", ui-serif, Georgia, serif'],
    ];

    public static function has(string $key): bool
    {
        return isset(self::FONTS[$key]);
    }

    public static function stack(string $key): string
    {
        return (self::FONTS[$key] ?? self::FONTS['sans'])['stack'];
    }

    /**
     * Stylesheet URL for the fonts a theme uses, or null when both are system fonts.
     *
     * @param  array<string, string>  $tokens
     */
    public static function url(array $tokens): ?string
    {
        $families = [];

        foreach (array_unique([$tokens['headingFont'] ?? 'sans', $tokens['bodyFont'] ?? 'sans']) as $key) {
            $font = self::FONTS[$key] ?? null;

            if ($font && $font['slug']) {
                $families[] = $font['slug'].':'.$font['weights'];
            }
        }

        return $families ? 'https://fonts.bunny.net/css?family='.implode('|', $families).'&display=swap' : null;
    }

    /** @return array<string, string> key => label, for the editor. */
    public static function options(): array
    {
        return array_map(fn ($f) => $f['label'], self::FONTS);
    }
}
