<?php

namespace App\Platform\Apps;

use App\Packages\InvalidPackage;

/**
 * The contract for an app's app.json. The platform reads it to build the Apps page, the menu,
 * permissions and settings screen, so an app only has to describe itself once.
 *
 *   id, name, version, description
 *   default   "on" (installed for every store, can be switched off), "off", or "locked" (essential)
 *   entry     class that implements AppEntry
 *   events    events the app listens to (documentation and the permission list; the entry registers them)
 *   settings  fields for the settings screen: {key, label, type: text|password|toggle|select, secret?, options?}
 *   permissions   plain-language list of what the app can access, shown to the merchant
 *   admin     {nav: [{group, title, href}]}
 */
class AppManifest
{
    public const DEFAULTS = ['on', 'off', 'locked'];

    public const SETTING_TYPES = ['text', 'password', 'toggle', 'select'];

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     *
     * @throws InvalidPackage
     */
    public static function validate(array $m): array
    {
        $errors = [];

        if (($m['kind'] ?? 'app') !== 'app') {
            $errors[] = 'kind must be "app".';
        }

        if (! is_string($m['id'] ?? null) || ! preg_match('/^[a-z0-9][a-z0-9-]{1,38}$/', $m['id'])) {
            $errors[] = 'id must be lowercase letters, numbers and dashes.';
        }

        if (! is_string($m['name'] ?? null) || mb_strlen(trim($m['name'])) < 2 || mb_strlen($m['name']) > 40) {
            $errors[] = 'name must be 2 to 40 characters.';
        }

        if (! is_string($m['version'] ?? null) || ! preg_match('/^\d+\.\d+\.\d+$/', $m['version'])) {
            $errors[] = 'version must be like 1.0.0.';
        }

        if (isset($m['description']) && (! is_string($m['description']) || mb_strlen($m['description']) > 240)) {
            $errors[] = 'description must be text up to 240 characters.';
        }

        if (! in_array($m['default'] ?? 'off', self::DEFAULTS, true)) {
            $errors[] = 'default must be one of: '.implode(', ', self::DEFAULTS).'.';
        }

        if (! is_string($m['entry'] ?? null) || ! preg_match('/^App\\\\Apps\\\\[A-Za-z0-9]+\\\\[A-Za-z0-9]+$/', $m['entry'])) {
            $errors[] = 'entry must be a class inside App\\Apps\\<Name>\\.';
        }

        foreach ((array) ($m['settings'] ?? []) as $i => $field) {
            if (! is_array($field) || ! preg_match('/^[a-z][a-z0-9_]{0,40}$/', (string) ($field['key'] ?? '')) || ! is_string($field['label'] ?? null)) {
                $errors[] = "settings.$i needs a key (snake_case) and a label.";
            } elseif (! in_array($field['type'] ?? 'text', self::SETTING_TYPES, true)) {
                $errors[] = "settings.{$field['key']} has an unknown type.";
            }
        }

        foreach ((array) ($m['blocks'] ?? []) as $type => $variants) {
            if (! preg_match('/^[a-z][a-z0-9_]{1,40}$/', (string) $type) || ! is_array($variants) || $variants === []) {
                $errors[] = "blocks.$type needs a snake_case name and a list of layouts.";
            }

            // The storefront refuses to start when a block has fewer than three layouts, so a manifest must not promise fewer.
            if (is_array($variants) && $variants !== [] && count($variants) < 3) {
                $errors[] = "blocks.$type needs at least 3 layouts.";
            }
        }

        foreach ((array) ($m['admin']['nav'] ?? []) as $i => $item) {
            if (! is_array($item) || ! is_string($item['title'] ?? null) || ! preg_match('#^/[a-z0-9/_-]*$#', (string) ($item['href'] ?? ''))) {
                $errors[] = "admin.nav.$i needs a title and a path starting with /.";
            }
        }

        if ($errors !== []) {
            throw new InvalidPackage($errors);
        }

        return [
            'id' => $m['id'],
            'kind' => 'app',
            'name' => trim($m['name']),
            'version' => $m['version'],
            'description' => $m['description'] ?? '',
            'default' => $m['default'] ?? 'off',
            'entry' => $m['entry'],
            'category' => $m['category'] ?? null,
            'events' => array_values((array) ($m['events'] ?? [])),
            'settings' => array_map(fn ($f) => $f + ['type' => 'text'], array_values((array) ($m['settings'] ?? []))),
            'permissions' => array_values((array) ($m['permissions'] ?? [])),
            'admin' => ['nav' => array_values((array) ($m['admin']['nav'] ?? []))],
            // Only present when the app has sections, so adding the feature did not change older apps' contents.
        ] + (($m['blocks'] ?? []) ? ['blocks' => (array) $m['blocks']] : []);
    }
}
