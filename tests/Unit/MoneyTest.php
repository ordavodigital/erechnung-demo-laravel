<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Rules\Iban;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('cents')]
    public function test_parses_decimal_strings_into_cents(string $input, int $expected): void
    {
        $this->assertSame($expected, Money::toCents($input));
    }

    /** @return array<string, array{string, int}> */
    public static function cents(): array
    {
        return [
            'integer' => ['1200', 120000],
            'two decimals' => ['29.90', 2990],
            'one decimal' => ['95.5', 9550],
            'rounds half up' => ['0.125', 13],
        ];
    }

    public function test_rejects_invalid_input(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toCents('12,5x');
    }

    public function test_line_amount_and_vat_round_half_up_without_floats(): void
    {
        // 0,5 × 0,03 € = 0,015 € → 0,02 €
        $this->assertSame(2, Money::lineAmount(Money::toScaledQuantity('0.5'), Money::toCents('0.03')));
        // 2,5 Std. × 95,00 € = 237,50 €
        $this->assertSame(23750, Money::lineAmount(Money::toScaledQuantity('2.5'), Money::toCents('95.00')));
        // 7 % of 29,90 € = 2,093 € → 2,09 €
        $this->assertSame(209, Money::vat(2990, 7));
    }

    public function test_formats_amounts_and_quantities_in_german(): void
    {
        $this->assertSame('2.364,39 €', Money::format(236439));
        $this->assertSame('1,5', Money::formatQuantity(Money::toScaledQuantity('1.5')));
        $this->assertSame('8', Money::formatQuantity(Money::toScaledQuantity('8')));
    }

    public function test_iban_checksum(): void
    {
        $this->assertTrue(Iban::hasValidChecksum('DE02120300000000202051'));
        $this->assertFalse(Iban::hasValidChecksum('DE03120300000000202051'));
    }
}
