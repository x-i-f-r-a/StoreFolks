<?php

namespace App\Shipping;

/** What is being sent: the lines (title, sku, quantity, price in paise), the weight in grams and the box in centimetres. */
final class Parcel
{
    /**
     * @param  array<int, array{title: string, sku: ?string, quantity: int, price: int}>  $lines
     * @param  array{length: int, breadth: int, height: int}  $box
     */
    public function __construct(public readonly array $lines, public readonly int $weightGrams, public readonly array $box) {}

    /** The value of what is inside, in paise. */
    public function value(): int
    {
        return array_sum(array_map(fn ($l) => $l['price'] * $l['quantity'], $this->lines));
    }

    public function units(): int
    {
        return array_sum(array_column($this->lines, 'quantity'));
    }
}
