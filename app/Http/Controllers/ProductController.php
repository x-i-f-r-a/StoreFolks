<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'archived'])],
        ]);

        $products = Product::query()
            ->with('featuredImage')
            ->withCount('variants')
            ->withSum('variants as inventory_total', 'inventory_quantity')
            ->withMin('variants as price_min', 'price')
            ->withMax('variants as price_max', 'price')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('vendor', 'like', "%{$term}%")
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%{$term}%"));
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => $filters + ['q' => null, 'status' => null],
            'counts' => [
                'all' => Product::query()->count(),
                'active' => Product::query()->where('status', 'active')->count(),
                'draft' => Product::query()->where('status', 'draft')->count(),
                'archived' => Product::query()->where('status', 'archived')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('products/form', [
            'product' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        // Over the plan's product limit (only when the platform enforces billing)?
        if ($why = app(\App\Billing\Billing::class)->refusal($request->attributes->get('store'), 'products')) {
            return back()->withErrors(['title' => $why]);
        }

        $product = $this->products->save(null, $request->validated(), $request->user());

        return to_route('products.edit', $product)->toast('Product created.');
    }

    public function edit(Product $product): Response
    {
        $product->load(['variants', 'images', 'categories:id']);

        return Inertia::render('products/form', [
            'product' => [
                ...$product->only([
                    'id', 'title', 'slug', 'description', 'status', 'vendor', 'product_type', 'tags',
                    'options', 'hsn_code', 'gst_rate', 'seo_title', 'seo_description',
                ]),
                'tags' => $product->tags ?? [],
                'options' => $product->options ?? [],
                'variants' => $product->variants,
                'images' => $product->images,
                'category_ids' => $product->categories->pluck('id'),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->save($product, $request->validated(), $request->user());

        return back()->toast('Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return to_route('products.index')->toast('Product deleted.');
    }

    /**
     * Bulk status change from the product list.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1', 'max:4294967295'],
            'action' => ['required', Rule::in(['active', 'draft', 'archived', 'delete'])],
        ]);

        $products = Product::query()->whereIn('id', $data['ids'])->get();

        foreach ($products as $product) {
            $data['action'] === 'delete'
                ? $this->products->delete($product)
                : $product->update(['status' => $data['action']]);
        }

        return back()->toast($products->count().' product(s) updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('title')->get(['id', 'title']),
            'gstRates' => config('storefolks.gst_rates'),
            'defaultGstRate' => request()->attributes->get('store')->setting('default_gst_rate'),
        ];
    }
}
