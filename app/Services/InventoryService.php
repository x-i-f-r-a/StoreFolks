<?php

namespace App\Services;

use App\Models\InventoryAdjustment;
use App\Models\ProductVariant;
use App\Models\User;

class InventoryService
{
    /**
     * Change a variant's stock by $delta and record why.
     */
    public function adjust(
        ProductVariant $variant,
        int $delta,
        string $reason,
        ?string $note = null,
        ?User $user = null,
        ?int $orderId = null,
    ): InventoryAdjustment {
        $variant->inventory_quantity += $delta;
        $variant->save();

        return InventoryAdjustment::create([
            'variant_id' => $variant->id,
            'user_id' => $user?->id,
            'delta' => $delta,
            'quantity_after' => $variant->inventory_quantity,
            'reason' => $reason,
            'note' => $note,
            'order_id' => $orderId,
        ]);
    }

    /**
     * Set an absolute quantity (stocktake). No-op when unchanged.
     */
    public function set(ProductVariant $variant, int $quantity, string $reason = 'correction', ?User $user = null): void
    {
        $delta = $quantity - $variant->inventory_quantity;

        if ($delta !== 0) {
            $this->adjust($variant, $delta, $reason, null, $user);
        }
    }
}
