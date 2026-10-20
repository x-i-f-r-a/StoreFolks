<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lightweight JSON lookups for pickers in the admin (order creation).
 */
class SearchController extends Controller
{
    public function variants(Request $request): JsonResponse
    {
        $term = (string) $request->query('q', '');

        $variants = ProductVariant::query()
            ->with(['product:id,title,status', 'product.featuredImage'])
            ->whereHas('product', fn ($p) => $p->where('status', 'active')->when($term, fn ($p) => $p->where('title', 'like', "%{$term}%")))
            ->limit(15)
            ->get()
            ->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'product' => $v->product->title,
                'variant' => $v->title === 'Default Title' ? null : $v->title,
                'sku' => $v->sku,
                'price' => $v->price,
                'stock' => $v->track_inventory ? $v->inventory_quantity : null,
                'image' => $v->product->featuredImage?->url,
            ]);

        return response()->json($variants);
    }

    public function customers(Request $request): JsonResponse
    {
        $term = (string) $request->query('q', '');

        $customers = Customer::query()
            ->when($term, fn ($q) => $q->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            }))
            ->with(['addresses' => fn ($q) => $q->orderByDesc('is_default')->limit(1)])
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone']);

        return response()->json($customers);
    }
}
