<?php

namespace App\Services\Imports;

use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Csv\CsvReader;
use App\Services\InventoryService;

/**
 * Bulk stock update: sets each variant's quantity by SKU.
 */
class InventoryImporter
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public function import(array $rows, ?User $actor = null): ImportResult
    {
        $result = new ImportResult;

        foreach ($rows as $line => $row) {
            $sku = CsvReader::pick($row, 'sku', 'variantsku');
            $qty = CsvReader::pick($row, 'quantity', 'variantinventoryqty', 'onhand', 'available');

            if ($sku === '' || ! preg_match('/^-?\d+$/', $qty)) {
                $result->error("Row {$line}: needs a SKU and a whole-number quantity.");

                continue;
            }

            $variants = ProductVariant::query()->where('sku', $sku)->get();

            if ($variants->isEmpty()) {
                $result->error("Row {$line}: no product with SKU {$sku}.");

                continue;
            }

            foreach ($variants as $variant) {
                $this->inventory->set($variant, (int) $qty, 'correction', $actor);
                $variant->update(['track_inventory' => true]);
            }

            $result->updated += $variants->count();
        }

        return $result;
    }
}
