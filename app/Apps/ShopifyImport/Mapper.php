<?php

namespace App\Apps\ShopifyImport;

use Illuminate\Support\Str;

/**
 * Turns Shopify's Admin API records into the rows our CSV importers already read (the same columns as a Shopify
 * export), so a migration and an uploaded export go through one set of rules for slugs, variants, images and GST.
 */
class Mapper
{
    /**
     * One product becomes one row per variant; the first carries the product's own fields. Extra pictures follow as rows with no variant.
     *
     * @param  array<string, mixed>  $p
     * @param  array<int, string>  $collections  Titles of the collections the product is in.
     * @return array<int, array<string, string>>
     */
    public static function productRows(array $p, array $collections): array
    {
        $options = collect($p['options'] ?? [])->sortBy('position')->values();
        $images = collect($p['images'] ?? [])->sortBy('position')->values();
        $rows = [];

        foreach (array_values((array) ($p['variants'] ?? [])) as $i => $v) {
            $image = $images->get($i);
            $row = [
                'handle' => (string) ($p['handle'] ?? ''),
                'option1name' => (string) ($options[0]['name'] ?? ''),
                'option2name' => (string) ($options[1]['name'] ?? ''),
                'option3name' => (string) ($options[2]['name'] ?? ''),
                'option1value' => (string) ($v['option1'] ?? ''),
                'option2value' => (string) ($v['option2'] ?? ''),
                'option3value' => (string) ($v['option3'] ?? ''),
                'variantsku' => (string) ($v['sku'] ?? ''),
                'variantgrams' => (string) ($v['grams'] ?? ''),
                'variantinventorytracker' => (string) ($v['inventory_management'] ?? ''),
                'variantinventoryqty' => ($v['inventory_management'] ?? null) ? (string) max(0, (int) ($v['inventory_quantity'] ?? 0)) : '',
                'variantinventorypolicy' => (string) ($v['inventory_policy'] ?? ''),
                'variantprice' => (string) ($v['price'] ?? '0'),
                'variantcompareatprice' => (string) ($v['compare_at_price'] ?? ''),
                'variantrequiresshipping' => ($v['requires_shipping'] ?? true) ? 'true' : 'false',
                'variantbarcode' => (string) ($v['barcode'] ?? ''),
                'imagesrc' => (string) ($image['src'] ?? ''),
                'imageposition' => $image ? (string) ($image['position'] ?? $i + 1) : '',
                'imagealttext' => (string) ($image['alt'] ?? ''),
            ];

            if ($i === 0) {
                $row += [
                    'title' => (string) ($p['title'] ?? ''),
                    'bodyhtml' => (string) ($p['body_html'] ?? ''),
                    'vendor' => (string) ($p['vendor'] ?? ''),
                    'type' => (string) ($p['product_type'] ?? ''),
                    'tags' => is_array($p['tags'] ?? null) ? implode(', ', $p['tags']) : (string) ($p['tags'] ?? ''),
                    'status' => in_array($p['status'] ?? '', ['active', 'draft', 'archived'], true) ? $p['status'] : 'draft',
                    'categories' => implode(', ', array_map(fn ($t) => str_replace(',', ' ', $t), $collections)),
                ];
            }

            $rows[] = $row;
        }

        // Pictures beyond the number of variants.
        foreach ($images->slice(count($rows)) as $image) {
            $rows[] = ['handle' => (string) ($p['handle'] ?? ''), 'imagesrc' => (string) $image['src'], 'imageposition' => (string) ($image['position'] ?? ''), 'imagealttext' => (string) ($image['alt'] ?? '')];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $c
     * @return array<string, string>
     */
    public static function customerRow(array $c): array
    {
        $a = $c['default_address'] ?? [];

        return [
            'email' => (string) ($c['email'] ?? ''),
            'firstname' => (string) ($c['first_name'] ?? ''),
            'lastname' => (string) ($c['last_name'] ?? ''),
            'phone' => (string) ($c['phone'] ?? ($a['phone'] ?? '')),
            'acceptsmarketing' => (($c['email_marketing_consent']['state'] ?? '') === 'subscribed' || ($c['accepts_marketing'] ?? false)) ? 'yes' : 'no',
            'tags' => (string) ($c['tags'] ?? ''),
            'note' => (string) ($c['note'] ?? ''),
            'address1' => (string) ($a['address1'] ?? ''),
            'address2' => (string) ($a['address2'] ?? ''),
            'city' => (string) ($a['city'] ?? ''),
            'province' => (string) ($a['province'] ?? ''),
            'provincecode' => (string) ($a['province_code'] ?? ''),
            'zip' => (string) ($a['zip'] ?? ''),
        ];
    }

    /** Rupees in Shopify's text ("1299.50") to paise. */
    public static function paise(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Shopify's payment gateway names to our payment method. */
    public static function paymentMethod(array $order): string
    {
        $names = Str::lower(implode(' ', (array) ($order['payment_gateway_names'] ?? [])));

        return match (true) {
            str_contains($names, 'cash on delivery') || str_contains($names, 'cod') || str_contains($names, 'cash_on_delivery') => 'cod',
            str_contains($names, 'razorpay') => 'razorpay',
            str_contains($names, 'cashfree') => 'cashfree',
            default => 'manual',
        };
    }
}
