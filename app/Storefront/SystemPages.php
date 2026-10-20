<?php

namespace App\Storefront;

use App\Models\Store;
use App\Platform\Apps\AppGate;

/**
 * The pages every store has by itself (cart, search, login, the account, and the pages apps add), so a menu can link to any
 * of them. A link to one stores only the page's key; the address comes from this list, so a menu can never hold an address
 * that is not really one of the store's own pages.
 */
class SystemPages
{
    /** @var array<string, array{title: string, path: string, needs?: string, accounts?: bool}> */
    private const PAGES = [
        'cart' => ['title' => 'Cart', 'path' => '/cart'],
        'search' => ['title' => 'Search results', 'path' => '/search'],
        'login' => ['title' => 'Log in', 'path' => '/account/login', 'accounts' => true],
        'register' => ['title' => 'Create an account', 'path' => '/account/register', 'accounts' => true],
        'account' => ['title' => 'My account', 'path' => '/account', 'accounts' => true],
        'orders' => ['title' => 'My orders', 'path' => '/account/orders', 'accounts' => true],
        'wishlist' => ['title' => 'Wishlist', 'path' => '/wishlist', 'needs' => 'wishlist'],
        'rewards' => ['title' => 'Reward coins', 'path' => '/rewards', 'needs' => 'rewards', 'accounts' => true],
        'credit' => ['title' => 'Store credit', 'path' => '/credit', 'needs' => 'store-credit', 'accounts' => true],
    ];

    /**
     * The pages this store has right now: account pages are left out when the store has no accounts, and an app's pages when
     * the app is off.
     *
     * @return array<string, array{title: string, path: string}>
     */
    public static function for(Store $store): array
    {
        $accounts = app(CustomerAccounts::class)->mode($store) !== 'off';
        $out = [];

        foreach (self::PAGES as $key => $page) {
            if (($page['accounts'] ?? false) && ! $accounts) {
                continue;
            }

            if (isset($page['needs']) && ! app(AppGate::class)->enabled($page['needs'], $store->id)) {
                continue;
            }

            $out[$key] = ['title' => $page['title'], 'path' => $page['path']];
        }

        return $out;
    }

    /** Every key that could ever be saved, whether or not the page exists for this store today. */
    public static function keys(): array
    {
        return array_keys(self::PAGES);
    }

    public static function path(?Store $store, string $key): ?string
    {
        return $store ? (self::for($store)[$key]['path'] ?? null) : null;
    }

    public static function title(string $key): ?string
    {
        return self::PAGES[$key]['title'] ?? null;
    }
}
