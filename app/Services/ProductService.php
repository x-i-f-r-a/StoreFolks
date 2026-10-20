<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Storefront\MenuLinks;
use App\Support\Media;
use App\Support\Slug;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Create or update a product with its variants, categories and any new images.
     *
     * @param  array<string, mixed>  $data  Validated ProductRequest data.
     */
    public function save(?Product $product, array $data, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($product, $data, $actor) {
            $options = collect($data['options'] ?? [])
                ->filter(fn ($o) => filled($o['name'] ?? null))
                ->values()
                ->all();

            $attributes = [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
                'vendor' => $data['vendor'] ?? null,
                'product_type' => $data['product_type'] ?? null,
                'tags' => array_values(array_unique($data['tags'] ?? [])),
                'options' => $options ?: null,
                'hsn_code' => $data['hsn_code'] ?? null,
                'gst_rate' => $data['gst_rate'],
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
            ];

            if ($product) {
                $product->update($attributes);
            } else {
                $product = Product::create($attributes + ['slug' => Slug::unique(Product::class, $data['slug'] ?? $data['title'])]);
            }

            $this->syncVariants($product, $data['variants'], $actor);
            $product->categories()->sync($data['category_ids'] ?? []);

            if (! empty($data['images'])) {
                $this->addImages($product, $data['images']);
            }

            return $product;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addImages(Product $product, array $files): void
    {
        $position = (int) $product->images()->max('position');

        foreach ($files as $file) {
            $product->images()->create([
                'path' => Media::store($file, "stores/{$product->store_id}/products"),
                'position' => ++$position,
            ]);
        }
    }

    public function deleteImage(ProductImage $image): void
    {
        Media::delete($image->path);
        $image->delete();
    }

    public function delete(Product $product): void
    {
        foreach ($product->images as $image) {
            Media::delete($image->path);
        }

        $id = $product->id;
        $product->delete();
        app(MenuLinks::class)->forget('product', [$id]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncVariants(Product $product, array $rows, ?User $actor): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $keep = [];

        foreach (array_values($rows) as $position => $row) {
            $quantity = (int) ($row['inventory_quantity'] ?? 0);
            $attributes = [
                'title' => $this->variantTitle($row),
                'option1' => $row['option1'] ?? null,
                'option2' => $row['option2'] ?? null,
                'option3' => $row['option3'] ?? null,
                'sku' => $row['sku'] ?? null,
                'barcode' => $row['barcode'] ?? null,
                'price' => $row['price'],
                'compare_at_price' => $row['compare_at_price'] ?? null,
                'cost' => $row['cost'] ?? null,
                'track_inventory' => (bool) ($row['track_inventory'] ?? true),
                'allow_backorder' => (bool) ($row['allow_backorder'] ?? false),
                'weight_grams' => $row['weight_grams'] ?? null,
                'requires_shipping' => (bool) ($row['requires_shipping'] ?? true),
                'position' => $position,
            ];

            $variant = ! empty($row['id']) ? $existing->get($row['id']) : null;

            if ($variant) {
                $variant->update($attributes);
                $this->inventory->set($variant, $quantity, 'correction', $actor);
            } else {
                $variant = $product->variants()->create($attributes + ['inventory_quantity' => 0]);
                $this->inventory->set($variant, $quantity, 'initial', $actor);
            }

            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function variantTitle(array $row): string
    {
        $parts = array_filter([$row['option1'] ?? null, $row['option2'] ?? null, $row['option3'] ?? null], 'filled');

        return $parts ? implode(' / ', $parts) : 'Default Title';
    }
}
