<?php

namespace App\Services\Imports;

use App\Jobs\DownloadProductImage;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\Csv\CsvReader;
use App\Services\ProductService;
use App\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Imports products from a Shopify-style CSV (also what our own export writes).
 * Rows sharing a Handle form one product: the first row carries the product
 * fields, later rows add variants and extra images.
 */
class ProductImporter
{
    public function __construct(private ProductService $products) {}

    /**
     * @param  array<int, array<string, string>>  $rows  Output of CsvReader::read().
     */
    public function import(Store $store, array $rows, bool $updateExisting = false): ImportResult
    {
        $result = new ImportResult;

        foreach ($this->group($rows) as $handle => $group) {
            try {
                $this->importGroup($store, $handle, $group, $updateExisting, $result);
            } catch (Throwable $e) {
                report($e);
                $result->error("{$handle}: could not be imported.");
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array<string, array<int, array<string, string>>> Rows per handle, keyed by line number.
     */
    private function group(array $rows): array
    {
        $groups = [];
        $current = null;

        foreach ($rows as $line => $row) {
            $handle = Str::slug($row['handle'] ?? '');

            if ($handle === '' && ($row['title'] ?? '') !== '') {
                $handle = Str::slug($row['title']);
            }

            // A row without a handle continues the previous product (variant/image rows).
            $handle = $handle !== '' ? $handle : $current;

            if ($handle === null) {
                $groups['(row '.$line.')'][$line] = $row;

                continue;
            }

            $current = $handle;
            $groups[$handle][$line] = $row;
        }

        return $groups;
    }

    /**
     * @param  array<int, array<string, string>>  $group
     */
    private function importGroup(Store $store, string $handle, array $group, bool $update, ImportResult $result): void
    {
        $firstLine = array_key_first($group);
        $first = $group[$firstLine];
        $title = CsvReader::pick($first, 'title');

        if ($title === '') {
            $result->error("Row {$firstLine}: missing product title.");

            return;
        }

        $existing = Product::query()->where('slug', $handle)->first();

        if ($existing && ! $update) {
            $result->skipped++;
            $result->warn("{$handle}: already exists, skipped. Turn on 'Update existing' to overwrite.");

            return;
        }

        $optionNames = [];

        for ($n = 1; $n <= 3; $n++) {
            $name = CsvReader::pick($first, "option{$n}name");
            $optionNames[$n] = ($name !== '' && strcasecmp($name, 'Title') !== 0) ? $name : null;
        }

        $variants = [];
        $images = [];
        $rate = (int) $store->setting('default_gst_rate');

        foreach ($group as $line => $row) {
            $hasVariantData = CsvReader::pick($row, 'variantprice', 'variantsku', 'option1value', 'variantinventoryqty') !== '';

            if ($hasVariantData || $variants === []) {
                $variants[] = $this->variantFrom($row, $optionNames, $line, $result);
            }

            if (($src = CsvReader::pick($row, 'imagesrc')) !== '') {
                $images[] = [
                    'url' => $src,
                    'position' => (int) (CsvReader::pick($row, 'imageposition') ?: count($images) + 1),
                    'alt' => CsvReader::pick($row, 'imagealttext') ?: null,
                ];
            }
        }

        // Without options a product has exactly one variant; extra variant rows would be duplicates.
        if (count(array_filter($optionNames)) === 0 && count($variants) > 1) {
            $result->warn("{$handle}: extra variant rows ignored because the product has no options.");
            $variants = [$variants[0]];
        }

        $options = [];

        foreach ($optionNames as $n => $name) {
            if ($name === null) {
                continue;
            }

            $values = array_values(array_unique(array_filter(array_column($variants, "option{$n}"), fn ($v) => $v !== null && $v !== '')));
            $options[] = ['name' => $name, 'values' => $values];
        }

        // Reuse ids of variants that already exist so stock history and order links survive.
        if ($existing) {
            $byKey = $existing->variants()->get()->keyBy(fn ($v) => implode('|', [$v->option1, $v->option2, $v->option3]));

            foreach ($variants as &$v) {
                $v['id'] = $byKey->get(implode('|', [$v['option1'], $v['option2'], $v['option3']]))?->id;
            }
            unset($v);
        }

        $statusRaw = strtolower(CsvReader::pick($first, 'status'));
        $published = strtolower(CsvReader::pick($first, 'published'));
        $status = in_array($statusRaw, ['active', 'draft', 'archived'], true)
            ? $statusRaw
            : (in_array($published, ['true', 'yes', '1'], true) ? 'active' : 'draft');

        $gstRaw = CsvReader::pick($first, 'gstrate');
        $gst = in_array((int) $gstRaw, config('storefolks.gst_rates'), true) && $gstRaw !== '' ? (int) $gstRaw : $rate;

        $data = [
            'title' => $title,
            'slug' => $handle,
            'description' => CsvReader::pick($first, 'bodyhtml', 'description') ?: null,
            'status' => $status,
            'vendor' => CsvReader::pick($first, 'vendor') ?: null,
            'product_type' => CsvReader::pick($first, 'type', 'producttype') ?: null,
            'tags' => $this->list(CsvReader::pick($first, 'tags')),
            'options' => $options,
            'hsn_code' => preg_match('/^\d{4,8}$/', CsvReader::pick($first, 'hsncode')) ? CsvReader::pick($first, 'hsncode') : null,
            'gst_rate' => $gst,
            'seo_title' => CsvReader::pick($first, 'seotitle') ?: null,
            'seo_description' => Str::limit(CsvReader::pick($first, 'seodescription'), 320, '') ?: null,
            'variants' => $variants,
        ];

        $validator = Validator::make($data, [
            'title' => ['required', 'string', 'max:255'],
            'variants' => ['required', 'array', 'min:1', 'max:100'],
            'variants.*.price' => ['required', 'integer', 'min:0'],
            'options' => ['array', 'max:3'],
        ]);

        if ($validator->fails()) {
            $result->error("{$handle}: ".$validator->errors()->first());

            return;
        }

        DB::transaction(function () use ($store, $data, $existing, $first, $images, $result) {
            $categoryIds = collect($this->list(CsvReader::pick($first, 'categories')))
                ->map(fn ($name) => Category::query()->whereRaw('lower(title) = ?', [Str::lower($name)])->first()
                    ?? Category::create(['title' => $name, 'slug' => Slug::unique(Category::class, $name)]))
                ->pluck('id')->all();

            $product = $this->products->save($existing, $data + ['category_ids' => $categoryIds]);

            // Pull images from URLs in the background; never overwrite an existing gallery.
            if ($product->images()->count() === 0) {
                foreach ($images as $img) {
                    DownloadProductImage::dispatch($store->id, $product->id, $img['url'], $img['position'], $img['alt']);
                }
            }

            $existing ? $result->updated++ : $result->created++;
        });
    }

    /**
     * @param  array<int, string|null>  $optionNames
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function variantFrom(array $row, array $optionNames, int $line, ImportResult $result): array
    {
        $price = $this->paise(CsvReader::pick($row, 'variantprice', 'price'));

        if ($price === null) {
            $price = 0;
            $result->warn("Row {$line}: no valid price, set to ₹0.");
        }

        $tracker = CsvReader::pick($row, 'variantinventorytracker');
        $qty = CsvReader::pick($row, 'variantinventoryqty', 'quantity');

        $values = [];

        foreach ([1, 2, 3] as $n) {
            $values[$n] = $optionNames[$n] !== null ? (CsvReader::pick($row, "option{$n}value") ?: null) : null;
        }

        return [
            'id' => null,
            'option1' => $values[1],
            'option2' => $values[2],
            'option3' => $values[3],
            'sku' => CsvReader::pick($row, 'variantsku', 'sku') ?: null,
            'barcode' => CsvReader::pick($row, 'variantbarcode', 'barcode') ?: null,
            'price' => $price,
            'compare_at_price' => $this->paise(CsvReader::pick($row, 'variantcompareatprice', 'compareatprice')),
            'cost' => $this->paise(CsvReader::pick($row, 'costperitem', 'variantcost')),
            'track_inventory' => $tracker !== '' || $qty !== '',
            'inventory_quantity' => is_numeric($qty) ? (int) $qty : 0,
            'allow_backorder' => strtolower(CsvReader::pick($row, 'variantinventorypolicy')) === 'continue',
            'weight_grams' => is_numeric($g = CsvReader::pick($row, 'variantgrams', 'weightgrams')) ? (int) $g : null,
            'requires_shipping' => ! in_array(strtolower(CsvReader::pick($row, 'variantrequiresshipping')), ['false', 'no', '0'], true),
        ];
    }

    /** Rupee string ("1,299.50", "₹499") to integer paise, or null. */
    private function paise(string $value): ?int
    {
        $clean = preg_replace('/[^0-9.]/', '', $value);

        return ($clean === '' || ! is_numeric($clean)) ? null : (int) round(((float) $clean) * 100);
    }

    /** @return array<int, string> */
    private function list(string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $value)))));
    }
}
