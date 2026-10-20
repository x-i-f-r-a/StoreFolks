<?php

namespace App\Packages;

use App\Storefront\BlockCatalog;
use App\Storefront\PageSchema;
use App\Storefront\ThemeCatalog;
use App\Storefront\ThemeTokens;
use Illuminate\Validation\ValidationException;

/**
 * The contract for a theme package: pure data, never code. Everything a theme can say is checked
 * against the same catalogues the editor and storefront use, so an accepted theme can always render.
 *
 *   id            "publisher/slug"
 *   name, description, category, version (semver)
 *   tokens        colours, fonts and character (see ThemeTokens)
 *   layout        announcement bar, header and footer variants
 *   page_layouts  variant for each commerce page block (product_main, cart_view ...)
 *   home_template the home page sections; "{{store.name}}" is the only placeholder
 *   blocks        (optional) block manifests that ship with the theme, same publisher, up to 8
 *   requires      (optional) ids of published blocks from anyone that the theme uses, up to 8
 */
class ThemeManifest
{
    public const MAX_BYTES = 1_500_000;

    /** A theme written in HTML brings one stylesheet for the whole store, cleaned by CssScoper when served. */
    public const MAX_CSS_BYTES = 400_000;

    public const MAX_BLOCKS = 16;

    /** Text a theme may use where the store's own value goes. Replaced when the theme is applied. */
    public const PLACEHOLDER = '{{store.name}}';

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed> The manifest, cleaned.
     *
     * @throws InvalidPackage
     */
    public static function validate(array $m): array
    {
        $errors = [];
        // Stylesheets (the theme's own and its blocks') are cleaned by CssScoper when served, so they are not scanned as code here.
        $json = json_encode(array_replace(array_diff_key($m, ['css' => 1]), is_array($m['blocks'] ?? null) ? ['blocks' => array_map(fn ($b) => is_array($b) ? array_replace(array_diff_key($b, ['variants' => 1]), ['variants' => array_map(fn ($v) => is_array($v) ? array_diff_key($v, ['css' => 1]) : $v, is_array($b['variants'] ?? null) ? $b['variants'] : [])]) : $b, $m['blocks'])] : []), JSON_UNESCAPED_SLASHES) ?: '';
        $size = strlen((string) json_encode($m, JSON_UNESCAPED_SLASHES));

        if ($size > self::MAX_BYTES) {
            $errors[] = 'The manifest is larger than '.(self::MAX_BYTES / 1000).' KB.';
        }

        // Defence in depth: a theme is data, so nothing that looks like code or a remote script gets in.
        if (preg_match('/<\s*script|javascript:|on\w+\s*=\s*["\']|<\s*iframe|data:text\/html/i', $json)) {
            $errors[] = 'The manifest contains something that looks like code. Themes may only contain data.';
        }

        if (($m['kind'] ?? null) !== 'theme') {
            $errors[] = 'kind must be "theme".';
        }

        if (! is_string($m['id'] ?? null) || ! preg_match('#^[a-z0-9][a-z0-9-]{1,38}/[a-z0-9][a-z0-9-]{1,38}$#', $m['id'])) {
            $errors[] = 'id must look like "publisher/theme-name" (lowercase letters, numbers, dashes).';
        }

        if (! is_string($m['version'] ?? null) || ! preg_match('/^\d+\.\d+\.\d+$/', $m['version'])) {
            $errors[] = 'version must be like 1.0.0.';
        }

        if (! is_string($m['name'] ?? null) || mb_strlen(trim($m['name'])) < 2 || mb_strlen($m['name']) > 40) {
            $errors[] = 'name must be 2 to 40 characters.';
        }

        if (isset($m['description']) && (! is_string($m['description']) || mb_strlen($m['description']) > 200)) {
            $errors[] = 'description must be text up to 200 characters.';
        }

        if (! in_array($m['category'] ?? null, array_keys(ThemeCatalog::CATEGORIES), true)) {
            $errors[] = 'category must be one of: '.implode(', ', array_keys(ThemeCatalog::CATEGORIES)).'.';
        }

        // Tokens: every key must be a known token and its value valid, never silently dropped.
        $tokens = is_array($m['tokens'] ?? null) ? $m['tokens'] : [];
        $resolved = ThemeTokens::resolve($tokens);

        foreach ($tokens as $key => $value) {
            if (! array_key_exists($key, ThemeTokens::defaults())) {
                $errors[] = "tokens.$key is not a known token.";
            } elseif (($resolved[$key] ?? null) !== $value) {
                $errors[] = "tokens.$key has an invalid value".(in_array($key, ['headingFont', 'bodyFont'], true) ? ' (fonts must come from the font list)' : '').'.';
            }
        }

        $layout = is_array($m['layout'] ?? null) ? $m['layout'] : [];

        foreach (['announcement' => 'announcement_bar', 'header' => 'header', 'footer' => 'footer'] as $key => $block) {
            if (! is_string($layout[$key] ?? null) || ! BlockCatalog::hasVariant($block, $layout[$key])) {
                $errors[] = "layout.$key must be an existing $block layout.";
            }
        }

        if (! in_array($layout['announcementBg'] ?? null, PageSchema::STYLE['background'], true)) {
            $errors[] = 'layout.announcementBg must be one of: '.implode(', ', PageSchema::STYLE['background']).'.';
        }

        $pageLayouts = is_array($m['page_layouts'] ?? null) ? $m['page_layouts'] : [];

        foreach ($pageLayouts as $block => $variant) {
            if (! isset(BlockCatalog::SYSTEM[$block])) {
                $errors[] = "page_layouts.$block is not a commerce page block.";
            } elseif (! is_string($variant) || ! BlockCatalog::hasVariant($block, $variant)) {
                $errors[] = "page_layouts.$block uses a layout that does not exist.";
            }
        }

        // Blocks the theme brings along, or that it depends on. Its pages may use them.
        $bundled = [];
        $extra = [];

        foreach (is_array($m['blocks'] ?? null) ? array_values($m['blocks']) : [] as $i => $block) {
            if ($i >= self::MAX_BLOCKS) {
                $errors[] = 'A theme can bring at most '.self::MAX_BLOCKS.' blocks.';

                break;
            }

            try {
                $clean = BlockManifest::validate(is_array($block) ? $block : []);
                [$owner] = explode('/', $clean['id']);
                [$themeOwner] = explode('/', is_string($m['id'] ?? null) ? $m['id'] : '/');

                if ($owner !== $themeOwner) {
                    $errors[] = "blocks.$i: {$clean['id']} must be under the same publisher as the theme.";
                }

                $bundled[] = $clean;
                $extra[$clean['id']] = array_keys($clean['variants']);
            } catch (InvalidPackage $e) {
                foreach ($e->errors as $error) {
                    $errors[] = "blocks.$i: $error";
                }
            }
        }

        if (isset($m['css']) && (! is_string($m['css']) || strlen($m['css']) > self::MAX_CSS_BYTES)) {
            $errors[] = 'css must be text up to '.(self::MAX_CSS_BYTES / 1000).' KB.';
        }

        $requires = [];

        foreach (is_array($m['requires'] ?? null) ? array_values($m['requires']) : [] as $i => $id) {
            $found = is_string($id) ? CustomBlocks::publishedManifest($id) : null;

            if (! $found) {
                $errors[] = "requires.$i: ".(is_string($id) ? $id : 'that').' is not a published block.';
            } else {
                $requires[] = $id;
                $extra[$id] = array_keys($found['variants']);
            }

            if ($i >= 7) {
                break;
            }
        }

        $home = $m['home_template'] ?? null;

        if (! is_array($home)) {
            $errors[] = 'home_template is required.';
        } else {
            try {
                BlockCatalog::withExtra($extra, fn () => PageSchema::normalise(self::fill($home, 'Sample Store'), 'home'));
            } catch (ValidationException $e) {
                $errors[] = 'home_template: '.collect($e->errors())->flatten()->first();
            }

            if (preg_match_all('/\{\{[^}]*\}\}/', json_encode($home) ?: '', $found)) {
                foreach (array_unique($found[0]) as $placeholder) {
                    if ($placeholder !== self::PLACEHOLDER) {
                        $errors[] = "home_template uses an unknown placeholder $placeholder. Only ".self::PLACEHOLDER.' is allowed.';
                    }
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidPackage($errors);
        }

        return [
            'id' => $m['id'],
            'kind' => 'theme',
            'name' => trim($m['name']),
            'version' => $m['version'],
            'category' => $m['category'],
            'description' => $m['description'] ?? '',
            'core' => is_string($m['core'] ?? null) ? $m['core'] : '>=1.0',
            'tokens' => $resolved,
            'layout' => ['announcement' => $layout['announcement'], 'announcementBg' => $layout['announcementBg'], 'header' => $layout['header'], 'footer' => $layout['footer']],
            'page_layouts' => $pageLayouts,
            'home_template' => $home,
            // Only present when used, so themes without blocks keep exactly the contents they always had.
        ] + ($bundled ? ['blocks' => $bundled] : []) + ($requires ? ['requires' => $requires] : []) + (isset($m['css']) && $m['css'] !== '' ? ['css' => $m['css']] : []);
    }

    /** Swap the placeholder for the store's real name, anywhere in the template. */
    public static function fill(mixed $value, string $storeName): mixed
    {
        if (is_string($value)) {
            return str_replace(self::PLACEHOLDER, $storeName, $value);
        }

        return is_array($value) ? array_map(fn ($v) => self::fill($v, $storeName), $value) : $value;
    }

    /** @param array<string, mixed> $manifest */
    public static function checksum(array $manifest): string
    {
        return hash('sha256', json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '');
    }
}
