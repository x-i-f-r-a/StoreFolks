<?php

namespace App\Http\Controllers;

use App\Models\InventoryAdjustment;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stock' => ['nullable', Rule::in(['low', 'out'])],
        ]);

        $threshold = (int) $request->attributes->get('store')->setting('low_stock_threshold');

        $variants = ProductVariant::query()
            ->with(['product:id,title,status', 'product.featuredImage'])
            ->where('track_inventory', true)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('sku', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhereHas('product', fn ($p) => $p->where('title', 'like', "%{$term}%"));
            }))
            ->when(($filters['stock'] ?? null) === 'out', fn ($q) => $q->where('inventory_quantity', '<=', 0))
            ->when(($filters['stock'] ?? null) === 'low', fn ($q) => $q->whereBetween('inventory_quantity', [1, $threshold]))
            ->orderBy('inventory_quantity')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('inventory/index', [
            'variants' => $variants,
            'filters' => $filters + ['q' => null, 'stock' => null],
            'threshold' => $threshold,
        ]);
    }

    public function update(Request $request, ProductVariant $variant, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:-100000', 'max:10000000'],
            'reason' => ['nullable', Rule::in(['received', 'correction', 'damaged'])],
        ]);

        $inventory->set($variant, $data['quantity'], $data['reason'] ?? 'correction', $request->user());

        return back()->toast('Stock updated.');
    }

    public function history(ProductVariant $variant): JsonResponse
    {
        return response()->json(
            InventoryAdjustment::query()->where('variant_id', $variant->id)->latest('id')->limit(30)->get(),
        );
    }
}
