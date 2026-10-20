<?php

namespace App\Storefront;

use Illuminate\Validation\ValidationException;

/**
 * The canonical page format. It does not depend on Puck or any editor:
 *
 *   { "schemaVersion": 1, "sections": [ { id, type, variant, props, style, visibility } ] }
 *
 * Anything an editor sends is validated and stripped here before it is stored.
 */
class PageSchema
{
    public const VERSION = 1;

    public const MAX_SECTIONS = 60;

    public const MAX_SECTION_BYTES = 40000;

    public const STYLE = [
        'background' => ['surface', 'subtle', 'brand', 'dark'],
        'align' => ['left', 'center'],
        'spacing' => ['compact', 'normal', 'roomy'],
    ];

    /** @return array{schemaVersion: int, sections: array<int, array<string, mixed>>} */
    public static function empty(): array
    {
        return ['schemaVersion' => self::VERSION, 'sections' => []];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  string  $pageType  home | page | product | category | cart | checkout | order_status
     * @return array{schemaVersion: int, sections: array<int, array<string, mixed>>}
     *
     * @throws ValidationException
     */
    public static function normalise(array $input, string $pageType = 'page'): array
    {
        if (($input['schemaVersion'] ?? null) !== self::VERSION) {
            self::fail('Unsupported page format version.');
        }

        $sections = $input['sections'] ?? null;

        if (! is_array($sections) || ! array_is_list($sections)) {
            self::fail('Sections must be a list.');
        }

        if (count($sections) > self::MAX_SECTIONS) {
            self::fail('A page can have at most '.self::MAX_SECTIONS.' sections.');
        }

        $seen = [];
        $clean = [];

        foreach ($sections as $i => $section) {
            $clean[] = self::section($section, "sections.$i", BlockCatalog::allowedFor($pageType), $seen);
        }

        if (($required = BlockCatalog::requiredFor($pageType)) && ! in_array($required, array_column($clean, 'type'), true)) {
            self::fail('This page needs its essential section and it cannot be removed.');
        }

        return ['schemaVersion' => self::VERSION, 'sections' => $clean];
    }

    /**
     * Normalise a shared region block (header or footer).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function region(string $name, array $input): array
    {
        $seen = [];

        return self::section($input, $name, [$name => BlockCatalog::REGIONS[$name]], $seen);
    }

    /**
     * @param  array<string, array<int, string>>  $allowed
     * @param  array<string, bool>  $seen
     * @return array<string, mixed>
     */
    private static function section(mixed $section, string $path, array $allowed, array &$seen): array
    {
        if (! is_array($section)) {
            self::fail("$path is not a section.");
        }

        $id = $section['id'] ?? null;
        $type = $section['type'] ?? null;
        $variant = $section['variant'] ?? null;

        if (is_string($type) && is_string($variant)) {
            $variant = BlockCatalog::canonicalVariant($type, $variant);
        }

        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id)) {
            self::fail("$path has an invalid id.");
        }

        if (isset($seen[$id])) {
            self::fail("$path repeats the id $id.");
        }

        $seen[$id] = true;

        if (! is_string($type) || ! isset($allowed[$type])) {
            self::fail("$path has an unknown section type.");
        }

        if (! is_string($variant) || ! in_array($variant, $allowed[$type], true)) {
            self::fail("$path has an unknown layout for $type.");
        }

        $props = $section['props'] ?? [];

        if (! is_array($props)) {
            self::fail("$path props must be an object.");
        }

        $props = self::stripEditorKeys($props);

        $style = [];

        foreach (self::STYLE as $key => $options) {
            if (isset($section['style'][$key]) && in_array($section['style'][$key], $options, true)) {
                $style[$key] = $section['style'][$key];
            }
        }

        $clean = [
            'id' => $id,
            'type' => $type,
            'variant' => $variant,
            'props' => $props,
            'style' => $style,
            'visibility' => [
                'mobile' => (bool) ($section['visibility']['mobile'] ?? true),
                'desktop' => (bool) ($section['visibility']['desktop'] ?? true),
            ],
        ];

        if (strlen((string) json_encode($clean)) > self::MAX_SECTION_BYTES) {
            self::fail("$path is too large.");
        }

        return $clean;
    }

    /**
     * Editors keep scratch values (keys starting with "__") in props; they are
     * never stored. Resolved values (href, url) are recomputed on every render.
     *
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private static function stripEditorKeys(array $props): array
    {
        foreach ($props as $key => $value) {
            if (is_string($key) && str_starts_with($key, '__')) {
                unset($props[$key]);
            } elseif (is_array($value)) {
                $props[$key] = self::stripEditorKeys($value);
            }
        }

        return $props;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['schema' => $message]);
    }
}
