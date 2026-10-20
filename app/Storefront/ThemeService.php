<?php

namespace App\Storefront;

use App\Models\Page;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Packages\CustomBlocks;
use App\Packages\ThemeSource;
use Illuminate\Validation\ValidationException;

class ThemeService
{
    public function __construct(private StorefrontProvisioner $provisioner) {}

    /**
     * Apply a theme. Looks change (colours, fonts, header and footer layout);
     * the merchant's text, images and products never do, unless they ask for
     * the home page layout to be reset too.
     *
     * With $live false the change is a draft the merchant reviews and publishes
     * in the editor. With $live true (a brand new store) it goes straight out.
     */
    public function apply(Store $store, string $slug, bool $resetHome = false, bool $live = false): void
    {
        $theme = ThemeSource::find($slug)
            ?? throw ValidationException::withMessages(['slug' => 'That theme does not exist.']);

        $this->provisioner->ensure($store);

        // A theme that comes with its own blocks gets them added to the store first, so its pages can use them.
        foreach ($theme['block_ids'] ?? [] as $id) {
            if ($block = CustomBlocks::package($id)) {
                CustomBlocks::install($store, $block);
            }
        }

        $row = StoreTheme::query()->firstOrFail();

        $current = $row->draft_regions ?? $row->regions;
        $regions = ThemeCatalog::regions($store, $theme, $current);

        $row->theme_slug = $slug;

        if ($live) {
            $row->fill(['tokens' => $theme['tokens'], 'regions' => $regions, 'draft_tokens' => null, 'draft_regions' => null]);
        } else {
            $row->fill(['draft_tokens' => $theme['tokens'], 'draft_regions' => $regions]);
        }

        $row->save();

        $this->applyPageLayouts($theme['page_layouts'] ?: ThemeCatalog::pageLayouts($slug), $live, $theme['name']);
        ThemeSource::recordInstall($store, $slug);

        if ($resetHome) {
            $home = Page::query()->where('type', 'home')->firstOrFail();
            $schema = ThemeCatalog::home($store, $theme);

            $live ? $home->publish($schema, $store->owner_id, $theme['name']) : $home->update(['draft' => $schema]);
        }
    }

    /**
     * Give every commerce page (product, category, cart, checkout, confirmation, login, account) the
     * theme's layout, so one click restyles the whole store. Each page keeps its previous version in
     * History, so nothing is lost and any page can be restored.
     */
    private function applyPageLayouts(array $layouts, bool $live, string $themeName): void
    {

        foreach (BlockCatalog::SYSTEM as $block => $def) {
            $variant = $layouts[$block] ?? null;
            $page = Page::query()->where('type', $def['page'])->first();

            if (! $variant || ! $page) {
                continue;
            }

            $schema = $page->draft ?? $page->publishedVersion?->schema ?? StarterContent::system($def['page']);
            $schema['sections'] = array_map(fn (array $section) => $section['type'] === $block ? [...$section, 'variant' => $variant] : $section, $schema['sections'] ?? []);

            $live ? $page->publish($schema, $page->store->owner_id, $themeName) : $page->update(['draft' => $schema]);
        }
    }

    /** True while a page is still starter or theme-made content, so changing its layout loses nothing the merchant wrote. */
    public function pageUntouched(Page $page): bool
    {
        $generated = array_merge(['Starter'], array_column(ThemeSource::all(), 'name'));

        return ! $page->versions()->where(fn ($q) => $q->whereNull('label')->orWhereNotIn('label', $generated))->exists();
    }

    /** The theme a new store starts with: the first free theme for its category. */
    public function applyRecommended(Store $store): void
    {
        $category = ThemeCatalog::categoryFor($store->category);
        $theme = ThemeSource::forCategory($category)[0];

        $this->apply($store, $theme['slug'], resetHome: true, live: true);
    }
}
