<?php

declare(strict_types=1);

namespace App\Data;

use App\Support\Money;

/** One invoice line. Prices are net amounts in cents, the quantity is scaled by 10^4. */
final readonly class InvoiceLine
{
    public function __construct(
        public string $id,
        public string $name,
        public int $scaledQuantity,
        public Unit $unit,
        public int $unitPriceCents,
        public int $vatRate,
    ) {}

    public function netAmount(): int
    {
        return Money::lineAmount($this->scaledQuantity, $this->unitPriceCents);
    }
}
