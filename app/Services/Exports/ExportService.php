<?php

namespace App\Services\Exports;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Csv\CsvWriter;
use Generator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV exports. Product and customer files follow Shopify's column names so
 * they round-trip with our importer and open cleanly elsewhere.
 */
class ExportService
{
    public const TYPES = ['products', 'customers', 'orders', 'inventory', 'discounts', 'subscribers'];

    public const PRODUCT_HEADERS = [
        'Handle', 'Title', 'Body (HTML)', 'Vendor', 'Type', 'Tags', 'Published',
        'Option1 Name', 'Option1 Value', 'Option2 Name', 'Option2 Value', 'Option3 Name', 'Option3 Value',
        'Variant SKU', 'Variant Grams', 'Variant Inventory Tracker', 'Variant Inventory Qty', 'Variant Inventory Policy',
        'Variant Price', 'Variant Compare At Price', 'Variant Requires Shipping', 'Variant Barcode', 'Cost per item',
        'Image Src', 'Image Position', 'Image Alt Text', 'SEO Title', 'SEO Description', 'Status',
        'Categories', 'HSN Code', 'GST Rate',
    ];

    public const CUSTOMER_HEADERS = [
        'First Name', 'Last Name', 'Email', 'Phone', 'Accepts Email Marketing',
        'Address1', 'Address2', 'City', 'Province', 'Zip', 'Country',
        'Total Orders', 'Total Spent', 'Tags', 'Note', 'Created At',
    ];

    public const INVENTORY_HEADERS = ['SKU', 'Handle', 'Title', 'Variant', 'Quantity'];

    public function download(string $type, string $storeSlug): StreamedResponse
    {
        $name = "{$type}-{$storeSlug}-".now()->format('Y-m-d').'.csv';

        return match ($type) {
            'products' => CsvWriter::download($name, self::PRODUCT_HEADERS, $this->products()),
            'customers' => CsvWriter::download($name, self::CUSTOMER_HEADERS, $this->customers()),
            'orders' => CsvWriter::download($name, $this->orderHeaders(), $this->orders()),
            'inventory' => CsvWriter::download($name, self::INVENTORY_HEADERS, $this->inventory()),
            'discounts' => CsvWriter::download($name, $this->discountHeaders(), $this->discounts()),
            'subscribers' => CsvWriter::download($name, ['Email', 'Source', 'Subscribed At'], $this->subscribers()),
        };
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function products(): Generator
    {
        $query = Product::query()->with(['variants', 'images', 'categories:id,title'])->orderBy('id');

        foreach ($query->lazyById(200) as $product) {
            $options = $product->options ?? [];
            $variants = $product->variants->values();
            $images = $product->images->values();
            $rows = max(1, $variants->count(), $images->count());

            for ($i = 0; $i < $rows; $i++) {
                $v = $variants->get($i);
                $img = $images->get($i);
                $first = $i === 0;

                yield [
                    $product->slug,
                    $first ? $product->title : '',
                    $first ? $product->description : '',
                    $first ? $product->vendor : '',
                    $first ? $product->product_type : '',
                    $first ? implode(', ', $product->tags ?? []) : '',
                    $first ? $product->status === 'active' : '',
                    $first ? ($options[0]['name'] ?? '') : '', $v?->option1,
                    $first ? ($options[1]['name'] ?? '') : '', $v?->option2,
                    $first ? ($options[2]['name'] ?? '') : '', $v?->option3,
                    $v?->sku,
                    $v?->weight_grams,
                    $v ? ($v->track_inventory ? 'shopify' : '') : '',
                    $v?->inventory_quantity,
                    $v ? ($v->allow_backorder ? 'continue' : 'deny') : '',
                    $v ? CsvWriter::money($v->price) : '',
                    $v ? CsvWriter::money($v->compare_at_price) : '',
                    $v ? $v->requires_shipping : '',
                    $v?->barcode,
                    $v ? CsvWriter::money($v->cost) : '',
                    $img?->url,
                    $img?->position,
                    $img?->alt,
                    $first ? $product->seo_title : '',
                    $first ? $product->seo_description : '',
                    $first ? $product->status : '',
                    $first ? $product->categories->pluck('title')->implode(', ') : '',
                    $first ? $product->hsn_code : '',
                    $first ? $product->gst_rate : '',
                ];
            }
        }
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function customers(): Generator
    {
        foreach (Customer::query()->with('addresses')->orderBy('id')->lazyById(500) as $c) {
            $a = $c->addresses->sortByDesc('is_default')->first();

            yield [
                $c->first_name, $c->last_name, $c->email, $c->phone, $c->accepts_marketing ? 'yes' : 'no',
                $a?->line1, $a?->line2, $a?->city, $a?->state, $a?->pincode, $a ? 'IN' : '',
                $c->orders_count, CsvWriter::money($c->total_spent), implode(', ', $c->tags ?? []), $c->notes,
                $c->created_at?->toDateTimeString(),
            ];
        }
    }

    /** @return array<int, string> */
    private function orderHeaders(): array
    {
        return [
            'Name', 'Invoice Number', 'Email', 'Phone', 'Financial Status', 'Paid at', 'Fulfillment Status', 'Status',
            'Currency', 'Subtotal', 'Shipping', 'Taxes', 'COD Fee', 'Total', 'Refunded', 'Discount Code', 'Discount Amount',
            'Payment Method', 'Created at', 'Cancelled at', 'Cancel Reason',
            'Lineitem quantity', 'Lineitem name', 'Lineitem price', 'Lineitem sku', 'Lineitem HSN', 'Lineitem GST %',
            'Shipping Name', 'Shipping Street', 'Shipping City', 'Shipping Province', 'Shipping Zip', 'Shipping Phone',
            'Notes', 'Tags',
        ];
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function orders(): Generator
    {
        foreach (Order::query()->with('items')->orderBy('id')->lazyById(200) as $o) {
            $ship = $o->shipping_address ?? [];
            $items = $o->items->values();

            foreach ($items->isEmpty() ? [null] : $items as $i => $item) {
                $first = $i === 0 || $item === null;

                yield [
                    '#'.$o->number,
                    $first ? $o->invoice_number : '',
                    $first ? $o->email : '',
                    $first ? $o->phone : '',
                    $first ? $o->payment_status : '',
                    $first ? $o->paid_at?->toDateTimeString() : '',
                    $first ? $o->fulfillment_status : '',
                    $first ? $o->status : '',
                    $first ? $o->currency : '',
                    $first ? CsvWriter::money($o->subtotal) : '',
                    $first ? CsvWriter::money($o->shipping_total) : '',
                    $first ? CsvWriter::money($o->tax_total) : '',
                    $first ? CsvWriter::money($o->cod_fee) : '',
                    $first ? CsvWriter::money($o->total) : '',
                    $first ? CsvWriter::money($o->refunded_total) : '',
                    $first ? $o->discount_code : '',
                    $first ? CsvWriter::money($o->discount_total) : '',
                    $first ? $o->payment_method : '',
                    $first ? $o->placed_at?->toDateTimeString() : '',
                    $first ? $o->cancelled_at?->toDateTimeString() : '',
                    $first ? $o->cancel_reason : '',
                    $item?->quantity,
                    $item ? trim($item->title.($item->variant_title ? ' - '.$item->variant_title : '')) : '',
                    $item ? CsvWriter::money($item->price) : '',
                    $item?->sku,
                    $item?->hsn_code,
                    $item?->tax_rate,
                    $first ? ($ship['name'] ?? '') : '',
                    $first ? trim(($ship['line1'] ?? '').' '.($ship['line2'] ?? '')) : '',
                    $first ? ($ship['city'] ?? '') : '',
                    $first ? ($ship['state'] ?? '') : '',
                    $first ? ($ship['pincode'] ?? '') : '',
                    $first ? ($ship['phone'] ?? '') : '',
                    $first ? $o->notes : '',
                    $first ? implode(', ', $o->tags ?? []) : '',
                ];
            }
        }
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function inventory(): Generator
    {
        foreach (ProductVariant::query()->with('product:id,title,slug')->orderBy('id')->lazyById(500) as $v) {
            yield [
                $v->sku, $v->product?->slug, $v->product?->title,
                $v->title === 'Default Title' ? '' : $v->title,
                $v->inventory_quantity,
            ];
        }
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function subscribers(): Generator
    {
        foreach (NewsletterSubscriber::query()->orderBy('id')->lazyById(500) as $s) {
            yield [$s->email, $s->source, $s->created_at?->toDateTimeString()];
        }
    }

    /** @return array<int, string> */
    private function discountHeaders(): array
    {
        return ['Code', 'Title', 'Type', 'Value', 'Minimum Order', 'Usage Limit', 'Times Used', 'One Per Customer', 'Starts At', 'Ends At', 'Active'];
    }

    /** @return Generator<int, array<int, scalar|null>> */
    private function discounts(): Generator
    {
        foreach (Discount::query()->orderBy('id')->lazyById(500) as $d) {
            yield [
                $d->code, $d->title, $d->type,
                $d->type === 'fixed' ? CsvWriter::money($d->value) : $d->value,
                CsvWriter::money($d->min_subtotal), $d->usage_limit, $d->used_count, $d->once_per_customer,
                $d->starts_at?->toDateTimeString(), $d->ends_at?->toDateTimeString(), $d->is_active,
            ];
        }
    }
}
