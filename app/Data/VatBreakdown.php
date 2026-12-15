<?php

declare(strict_types=1);

namespace App\Data;

/** VAT subtotal for one rate (BG-23), amounts in cents. */
final readonly class VatBreakdown
{
    public function __construct(
        public int $rate,
        public int $taxableAmount,
        public int $taxAmount,
    ) {}

    /** VAT category code: S (standard rate) or Z (zero rated). */
    public function category(): string
    {
        return $this->rate === 0 ? 'Z' : 'S';
    }
}
