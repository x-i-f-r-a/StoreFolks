<?php

namespace App\Storefront;

use App\Models\StoreTheme;

/**
 * Keeps the header menu and footer links pointing at things that exist. When a category or product is
 * deleted, every menu entry that linked to it is removed from both the live and the draft header and
 * footer, so the store never shows a link that goes nowhere and the editor never shows a stale one.
 */
class MenuLinks
{
    /**
     * @param  'category'|'product'  $kind
     * @param  array<int, int>  $ids
     */
    public function forget(string $kind, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $theme = StoreTheme::query()->first();

        if (! $theme) {
            return;
        }

        $changed = false;

        foreach (['regions', 'draft_regions'] as $column) {
            $regions = $theme->{$column};

            if (! is_array($regions)) {
                continue;
            }

            foreach (['header' => ['links'], 'footer' => ['links', 'social']] as $region => $keys) {
                foreach ($keys as $key) {
                    if (is_array($regions[$region]['props'][$key] ?? null)) {
                        $regions[$region]['props'][$key] = $this->drop($regions[$region]['props'][$key], $kind, $ids);
                    }
                }
            }

            if (is_array($regions['footer']['props']['columns'] ?? null)) {
                foreach ($regions['footer']['props']['columns'] as $i => $col) {
                    if (is_array($col['links'] ?? null)) {
                        $regions['footer']['props']['columns'][$i]['links'] = $this->drop($col['links'], $kind, $ids);
                    }
                }
            }

            if ($regions !== $theme->{$column}) {
                $theme->{$column} = $regions;
                $changed = true;
            }
        }

        if ($changed) {
            $theme->save();
        }
    }

    /**
     * @param  array<int, mixed>  $links
     * @param  array<int, int>  $ids
     * @return array<int, mixed>
     */
    private function drop(array $links, string $kind, array $ids): array
    {
        $kept = [];

        foreach ($links as $link) {
            if (! is_array($link)) {
                continue;
            }

            // Ids may have been saved as strings by the editor, so compare loosely on the integer value.
            $target = $link['link'] ?? [];
            $points = ($target['kind'] ?? null) === $kind && in_array((int) ($target['id'] ?? 0), $ids, true);

            if (is_array($link['children'] ?? null)) {
                $link['children'] = $this->drop($link['children'], $kind, $ids);
            }

            // A parent whose own link is gone survives only if it still opens a dropdown.
            if ($points && empty($link['children'])) {
                continue;
            }

            if ($points) {
                $link['link'] = ['kind' => 'url', 'value' => ''];
            }

            $kept[] = $link;
        }

        return $kept;
    }
}
