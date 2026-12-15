<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact money and quantity arithmetic without floats.
 *
 * Amounts are stored as integer cents, quantities as integers scaled by 10^4.
 */
final class Money
{
    public const QUANTITY_SCALE = 10_000;

    /** Parses a non-negative decimal string like "1200", "95.5" or "29.90" into cents. */
    public static function toCents(string|int|float $value): int
    {
        return self::scale((string) $value, 2);
    }

    /** Parses a non-negative decimal string with up to four decimals into a scaled quantity. */
    public static function toScaledQuantity(string|int|float $value): int
    {
        return self::scale((string) $value, 4);
    }

    /** Net line amount in cents: quantity × unit price, rounded half up. */
    public static function lineAmount(int $scaledQuantity, int $unitPriceCents): int
    {
        return intdiv($scaledQuantity * $unitPriceCents + intdiv(self::QUANTITY_SCALE, 2), self::QUANTITY_SCALE);
    }

    /** VAT in cents for a taxable amount and an integer rate in percent, rounded half up. */
    public static function vat(int $taxableCents, int $ratePercent): int
    {
        return intdiv($taxableCents * $ratePercent + 50, 100);
    }

    public static function toFloat(int $cents): float
    {
        return $cents / 100;
    }

    public static function quantityToFloat(int $scaledQuantity): float
    {
        return $scaledQuantity / self::QUANTITY_SCALE;
    }

    /** German formatting, e.g. 236439 → "2.364,39 €". */
    public static function format(int $cents, string $currency = 'EUR'): string
    {
        $symbol = $currency === 'EUR' ? '€' : $currency;

        return number_format($cents / 100, 2, ',', '.') . ' ' . $symbol;
    }

    /** German quantity formatting without trailing zeros, e.g. 80000 → "8", 15000 → "1,5". */
    public static function formatQuantity(int $scaledQuantity): string
    {
        $formatted = number_format($scaledQuantity / self::QUANTITY_SCALE, 4, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    private static function scale(string $value, int $decimals): int
    {
        $value = trim($value);
        if (!preg_match('/^(\d+)(?:\.(\d+))?$/', $value, $match)) {
            throw new InvalidArgumentException("Invalid decimal value '{$value}'.");
        }

        $fraction = $match[2] ?? '';
        if (strlen($fraction) > $decimals) {
            // Round half up on the first dropped digit.
            $roundUp = (int) $fraction[$decimals] >= 5;
            $fraction = substr($fraction, 0, $decimals);
        }

        $scaled = (int) ($match[1] . str_pad($fraction, $decimals, '0'));

        return isset($roundUp) && $roundUp ? $scaled + 1 : $scaled;
    }
}
