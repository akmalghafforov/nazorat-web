<?php

namespace App\Support;

/**
 * Quantities are stored as decimal(16,3) (pure substance: 16,6). Sums are done on integers in
 * the smallest unit so that floating point never drifts a balance below zero.
 */
final class Qty
{
    /** A decimal value as an integer count of 10^-$decimals units (thousandths by default). */
    public static function scaled(mixed $value, int $decimals = 3): int
    {
        return (int) round(((float) ($value ?? 0)) * (10 ** $decimals));
    }

    public static function unscaled(int $value, int $decimals = 3): float
    {
        return $value / (10 ** $decimals);
    }
}
