<?php

namespace App\Platform\Apps;

use App\Models\Package;
use App\Models\Store;
use App\Models\StorePackage;
use Illuminate\Validation\ValidationException;

/** A merchant's choices about an app: switch it on or off, and its settings. Secrets are stored encrypted. */
class AppInstaller
{
    public function __construct(private AppRegistry $apps, private AppGate $gate) {}

    public function enable(Store $store, string $appId): void
    {
        $this->setStatus($store, $appId, 'on');
    }

    public function disable(Store $store, string $appId): void
    {
        $manifest = $this->apps->find($appId);

        if ($manifest && $manifest['default'] === 'locked') {
            throw ValidationException::withMessages(['app' => "{$manifest['name']} is essential and cannot be turned off."]);
        }

        $this->setStatus($store, $appId, 'off');
    }

    /**
     * Save settings from the app's own form. Only keys the manifest declares are kept, and a blank
     * secret field means "keep what is saved", so a merchant never has to retype a key.
     *
     * @param  array<string, mixed>  $values
     */
    public function saveSettings(Store $store, string $appId, array $values): void
    {
        $manifest = $this->apps->find($appId) ?? throw ValidationException::withMessages(['app' => 'That app does not exist.']);
        $record = $this->record($store, $appId, create: true);
        $current = $record->settings ?? [];

        foreach ($manifest['settings'] as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $values)) {
                continue;
            }

            $value = $values[$key];

            if (($field['type'] ?? 'text') === 'password' && ($value === null || $value === '')) {
                continue;
            }

            $current[$key] = match ($field['type'] ?? 'text') {
                'toggle' => (bool) $value,
                'select' => in_array($value, array_column((array) ($field['options'] ?? []), 'value'), true) ? $value : ($current[$key] ?? null),
                default => is_string($value) ? mb_substr(trim($value), 0, 500) : null,
            };
        }

        $record->update(['settings' => $current]);
    }

    /**
     * Settings as the form should show them: secrets are never sent back, only whether one is saved.
     *
     * @return array<string, mixed>
     */
    public function settingsForForm(Store $store, string $appId): array
    {
        $manifest = $this->apps->find($appId);
        $saved = $this->record($store, $appId)?->settings ?? [];
        $out = [];

        foreach ($manifest['settings'] ?? [] as $field) {
            $key = $field['key'];
            $out[$key] = ($field['type'] ?? 'text') === 'password' ? '' : ($saved[$key] ?? ($field['default'] ?? ($field['type'] === 'toggle' ? false : '')));
            $out["{$key}_saved"] = ($field['type'] ?? 'text') === 'password' ? filled($saved[$key] ?? null) : null;
        }

        return $out;
    }

    /** One setting for use by the app itself. */
    public function setting(Store $store, string $appId, string $key, mixed $default = null): mixed
    {
        return ($this->record($store, $appId)?->settings ?? [])[$key] ?? $default;
    }

    private function setStatus(Store $store, string $appId, string $status): void
    {
        $this->record($store, $appId, create: true)->update(['status' => $status]);
        $this->gate->forget($appId, $store->id);
    }

    private function record(Store $store, string $appId, bool $create = false): ?StorePackage
    {
        $package = Package::query()->where('kind', 'app')->where('slug', $appId)->first();

        if (! $package || ! ($version = $package->latest())) {
            return $create ? throw ValidationException::withMessages(['app' => 'That app is not available.']) : null;
        }

        $query = StorePackage::query()->withoutGlobalScopes()->where(['store_id' => $store->id, 'package_id' => $package->id]);

        if (! $create) {
            return $query->first();
        }

        return $query->first() ?? StorePackage::query()->withoutGlobalScopes()->create([
            'store_id' => $store->id,
            'package_id' => $package->id,
            'package_version_id' => $version->id,
            // A new record starts at the app's default, so creating one to save a setting changes nothing else.
            'status' => $this->apps->find($appId)['default'] === 'off' ? 'off' : 'on',
            'installed_at' => now(),
        ]);
    }
}
