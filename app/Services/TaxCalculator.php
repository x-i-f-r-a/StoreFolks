<?php

namespace App\Services;

/**
 * GST maths on integer paise. Inclusive prices already contain the tax;
 * exclusive prices have it added on top.
 */
class TaxCalculator
{
    public static function taxOn(int $amount, int $ratePercent, bool $pricesIncludeTax): int
    {
        if ($ratePercent <= 0 || $amount <= 0) {
            return 0;
        }

        return $pricesIncludeTax
            ? (int) round($amount * $ratePercent / (100 + $ratePercent))
            : (int) round($amount * $ratePercent / 100);
    }

    /**
     * Intra-state supplies split GST evenly into CGST and SGST; inter-state
     * supplies carry IGST.
     *
     * @return array{cgst: int, sgst: int, igst: int}
     */
    public static function split(int $tax, bool $interstate): array
    {
        if ($interstate) {
            return ['cgst' => 0, 'sgst' => 0, 'igst' => $tax];
        }

        $cgst = intdiv($tax, 2);

        return ['cgst' => $cgst, 'sgst' => $tax - $cgst, 'igst' => 0];
    }
}
