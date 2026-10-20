<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'max:20'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $this->products->addImages($product, $data['images']);

        return back()->toast('Images uploaded.');
    }

    public function update(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'featured' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('featured')) {
            $image->update(['position' => ($product->images()->min('position') ?? 1) - 1]);
        }

        if (array_key_exists('alt', $data)) {
            $image->update(['alt' => $data['alt']]);
        }

        return back();
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->products->deleteImage($image);

        return back()->toast('Image removed.');
    }
}
