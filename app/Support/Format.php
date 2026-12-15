<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeInterface;

/** German display formatting for values read from incoming invoices. */
final class Format
{
    public static function amount(?float $value, ?string $currency = 'EUR'): string
    {
        if ($value === null) {
            return '–';
        }

        $symbol = ($currency ?? 'EUR') === 'EUR' ? '€' : $currency;

        return number_format($value, 2, ',', '.') . ' ' . $symbol;
    }

    public static function number(?float $value): string
    {
        if ($value === null) {
            return '–';
        }

        return rtrim(rtrim(number_format($value, 4, ',', '.'), '0'), ',');
    }

    public static function percent(?float $value): string
    {
        return $value === null ? '–' : self::number($value) . ' %';
    }

    public static function date(?DateTimeInterface $date): string
    {
        return $date?->format('d.m.Y') ?? '–';
    }

    public static function iban(?string $iban): string
    {
        return $iban === null ? '–' : trim(chunk_split($iban, 4, ' '));
    }
}
