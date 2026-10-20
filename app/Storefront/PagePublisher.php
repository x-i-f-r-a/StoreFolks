<?php

namespace App\Storefront;

use App\Models\Page;
use App\Models\PageVersion;
use App\Models\StoreTheme;
use Illuminate\Support\Facades\DB;

/**
 * Draft, publish and restore for the editor. The page content and the shared
 * theme (design tokens, header, footer) move together, so a published version
 * is always a complete, consistent store.
 */
class PagePublisher
{
    /**
     * Save editor changes as the draft. Nothing here reaches the live store.
     *
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>|null  $regions  {header, footer}
     * @param  array<string, mixed>|null  $tokens
     */
    public function saveDraft(Page $page, array $schema, ?array $regions = null, ?array $tokens = null): void
    {
        $clean = PageSchema::normalise($schema, $page->type);

        $theme = StoreTheme::query()->firstOrFail();
        $themeDraft = [];

        if ($regions !== null) {
            $cleanRegions = [];

            foreach (array_keys(BlockCatalog::REGIONS) as $name) {
                // The announcement bar is optional on stores that predate it.
                if ($name === 'announcement_bar' && empty($regions[$name])) {
                    continue;
                }

                $cleanRegions[$name] = PageSchema::region($name, $regions[$name] ?? []);
            }

            $themeDraft['draft_regions'] = $cleanRegions;
        }

        if ($tokens !== null) {
            $themeDraft['draft_tokens'] = ThemeTokens::resolve($tokens);
        }

        DB::transaction(function () use ($page, $clean, $theme, $themeDraft) {
            $page->update(['draft' => $clean]);
            $theme->update($themeDraft);
        });
    }

    /** Make the draft live: page content, header, footer and tokens together. */
    public function publish(Page $page, ?int $userId = null, ?string $label = null): PageVersion
    {
        $theme = StoreTheme::query()->firstOrFail();

        return DB::transaction(function () use ($page, $theme, $userId, $label) {
            $schema = $page->draft ?? $page->publishedVersion?->schema ?? PageSchema::empty();

            $theme->update([
                'tokens' => $theme->draft_tokens ?? $theme->tokens,
                'regions' => $theme->draft_regions ?? $theme->regions,
                'draft_tokens' => null,
                'draft_regions' => null,
            ]);

            $version = $page->publish($schema, $userId, $label);
            $version->update(['theme' => ['tokens' => $theme->tokens, 'regions' => $theme->regions]]);

            return $version;
        });
    }

    /** Put an old version back into the draft. It goes live only when published. */
    public function restore(Page $page, PageVersion $version): void
    {
        DB::transaction(function () use ($page, $version) {
            $page->update(['draft' => $version->schema]);

            if ($version->theme) {
                StoreTheme::query()->firstOrFail()->update([
                    'draft_tokens' => $version->theme['tokens'] ?? null,
                    'draft_regions' => $version->theme['regions'] ?? null,
                ]);
            }
        });
    }

    /** True when the draft really differs from what is live (ignoring empty values and defaults). */
    /**
     * A fingerprint of everything the editor works on: this page's draft and live version, and the
     * store-wide header, footer and theme. The editor sends back the one it loaded; if it no longer
     * matches, someone changed the page elsewhere (another tab, a theme being applied) and the save
     * is refused rather than quietly overwriting their work.
     */
    public function revision(Page $page): string
    {
        $page = Page::query()->whereKey($page->id)->firstOrFail(['id', 'draft', 'published_version_id']);
        $theme = StoreTheme::query()->first();

        return sha1(json_encode([
            $page->draft, $page->published_version_id,
            $theme?->regions, $theme?->tokens, $theme?->draft_regions, $theme?->draft_tokens,
        ]) ?: '');
    }

    public function hasUnpublishedChanges(Page $page): bool
    {
        $theme = StoreTheme::query()->first();
        $live = $page->publishedVersion?->schema;

        if ($page->draft !== null && $this->canonical($page->draft) != $this->canonical($live)) {
            return true;
        }

        return ($theme?->draft_tokens !== null && $theme->draft_tokens != $theme->tokens)
            || ($theme?->draft_regions !== null && $this->canonical($theme->draft_regions) != $this->canonical($theme->regions));
    }

    /**
     * Strip what makes two equal pages look different: empty values and the
     * style and visibility defaults an editor fills in.
     */
    private function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $item = $this->canonical($item);

            if ($item === null || $item === '' || $item === []) {
                continue;
            }

            $out[$key] = $item;
        }

        foreach (['align' => 'left', 'spacing' => 'normal', 'background' => 'surface'] as $k => $default) {
            if (isset($out['style']) && is_array($out['style']) && ($out['style'][$k] ?? null) === $default) {
                unset($out['style'][$k]);
            }
        }

        if (isset($out['style']) && $out['style'] === []) {
            unset($out['style']);
        }

        if (isset($out['visibility']) && $out['visibility'] == ['mobile' => true, 'desktop' => true]) {
            unset($out['visibility']);
        }

        return $out;
    }
}
