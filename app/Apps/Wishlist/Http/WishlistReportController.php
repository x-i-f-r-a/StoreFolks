<?php

namespace App\Apps\Wishlist\Http;

use App\Apps\Wishlist\Models\WishlistItem;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

/** Which products shoppers save most: interest you can act on with a discount, a restock or an email. */
class WishlistReportController
{
    public function __invoke(): Response
    {
        $counts = WishlistItem::query()->selectRaw('product_id, COUNT(*) as saves, COUNT(DISTINCT COALESCE(customer_id, token)) as people')
            ->groupBy('product_id')->orderByDesc('saves')->limit(30)->get();
        $products = Product::query()->with('images')->whereIn('id', $counts->pluck('product_id'))->get()->keyBy('id');

        return Inertia::render('apps/wishlist/index', [
            'rows' => $counts->map(fn ($c) => ['id' => (int) $c->product_id, 'title' => $products[$c->product_id]->title ?? 'Removed product', 'image' => $products[$c->product_id]?->images->first()?->url, 'saves' => (int) $c->saves, 'people' => (int) $c->people])->all(),
            'totals' => ['saves' => WishlistItem::query()->count(), 'people' => (int) WishlistItem::query()->selectRaw('COUNT(DISTINCT COALESCE(customer_id, token)) as n')->value('n')],
        ]);
    }
}
