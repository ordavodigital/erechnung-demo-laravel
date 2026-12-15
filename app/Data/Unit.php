<?php

declare(strict_types=1);

namespace App\Data;

/** Units of measure offered in the form, backed by UN/ECE Recommendation 20 codes. */
enum Unit: string
{
    case Hour = 'HUR';
    case Day = 'DAY';
    case LumpSum = 'LS';
    case Piece = 'H87';

    public function label(): string
    {
        return match ($this) {
            self::Hour => 'Std.',
            self::Day => 'Tag',
            self::LumpSum => 'pauschal',
            self::Piece => 'Stk.',
        };
    }

    /** German label for any UN/ECE code, also for codes this form does not offer. */
    public static function labelFor(?string $code): string
    {
        return self::tryFrom((string) $code)?->label() ?? match ($code) {
            'C62' => 'Stk.',
            'MON' => 'Monat',
            'KGM' => 'kg',
            'MTR' => 'm',
            default => (string) $code,
        };
    }
}
