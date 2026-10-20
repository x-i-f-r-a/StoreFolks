<?php

namespace App\Storefront;

use App\Models\Page;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Support\CurrentStore;

class StorefrontProvisioner
{
    /**
     * Make sure a store has a theme row and a published home page. Safe to call repeatedly.
     */
    public function ensure(Store $store): void
    {
        app(CurrentStore::class)->set($store);

        StoreTheme::query()->firstOrCreate([], [
            'store_id' => $store->id,
            'theme_slug' => 'starter',
            'tokens' => ThemeTokens::defaults(),
            'regions' => StarterContent::regions($store),
        ]);

        if (! Page::query()->where('slug', 'home')->exists()) {
            $page = Page::create([
                'store_id' => $store->id,
                'type' => 'home',
                'slug' => 'home',
                'title' => 'Home',
            ]);

            $page->publish(StarterContent::home($store), $store->owner_id, 'Starter');
        }

        foreach (BlockCatalog::SYSTEM_PAGES as $type) {
            if (! Page::query()->where('type', $type)->exists()) {
                Page::create([
                    'store_id' => $store->id,
                    'type' => $type,
                    'slug' => 'system-'.str_replace('_', '-', $type),
                    'title' => ucfirst(str_replace('_', ' ', $type)),
                ])->publish(StarterContent::system($type), $store->owner_id, 'Starter');
            }
        }
    }
}
