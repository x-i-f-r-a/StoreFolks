<?php

namespace App\Apps\Wishlist\Http;

use App\Apps\Wishlist\Models\WishlistItem;
use App\Apps\Wishlist\WishlistService;
use App\Models\Product;
use App\Storefront\PagePresenter;
use App\Storefront\SectionDataLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class WishlistController
{
    public function __construct(private WishlistService $wishlist, private PagePresenter $presenter) {}

    /** The shopper's saved products, as product cards. */
    public function show(Request $request, SectionDataLoader $loader): Response
    {
        $store = $request->attributes->get('storefront.store');
        $ids = $this->wishlist->ids();
        $products = $ids === [] ? collect() : $loader->cardQuery()->whereIn('id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();

        return Inertia::render('wishlist', [
            ...$this->presenter->shell($store),
            'wishlist' => ['products' => $loader->cards($products)],
        ])->toResponse($request);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'min:1', 'max:4294967295']]);

        $this->wishlist->toggle((int) $data['product_id']);

        return back();
    }
}
