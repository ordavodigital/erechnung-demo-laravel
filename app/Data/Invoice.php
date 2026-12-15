<?php

declare(strict_types=1);

namespace App\Data;

use App\Support\Money;
use DateTimeImmutable;

/**
 * Library-independent invoice. The same instance is used for the XRechnung,
 * the ZUGFeRD PDF and the totals shown on the page.
 */
final readonly class Invoice
{
    /**
     * @param  list<InvoiceLine>  $lines
     */
    public function __construct(
        public string $number,
        public DateTimeImmutable $issueDate,
        public DateTimeImmutable $deliveryDate,
        public int $paymentTermDays,
        public string $buyerReference,
        public Party $seller,
        public Party $buyer,
        public array $lines,
        public string $iban,
        public string $accountHolder,
        public string $currency = 'EUR',
        public ?string $note = null,
    ) {}

    public function dueDate(): DateTimeImmutable
    {
        return $this->issueDate->modify("+{$this->paymentTermDays} days");
    }

    public function paymentTerms(): string
    {
        return "Zahlbar innerhalb von {$this->paymentTermDays} Tagen ohne Abzug.";
    }

    /** Sum of all line net amounts in cents (BT-106). */
    public function netTotal(): int
    {
        return array_sum(array_map(fn (InvoiceLine $line) => $line->netAmount(), $this->lines));
    }

    /**
     * VAT per rate, highest rate first. The tax is rounded per rate as required by EN 16931.
     *
     * @return list<VatBreakdown>
     */
    public function vatBreakdowns(): array
    {
        $taxable = [];
        foreach ($this->lines as $line) {
            $taxable[$line->vatRate] = ($taxable[$line->vatRate] ?? 0) + $line->netAmount();
        }
        krsort($taxable);

        $result = [];
        foreach ($taxable as $rate => $amount) {
            $result[] = new VatBreakdown($rate, $amount, Money::vat($amount, $rate));
        }

        return $result;
    }

    /** Total VAT in cents (BT-110). */
    public function vatTotal(): int
    {
        return array_sum(array_map(fn (VatBreakdown $vat) => $vat->taxAmount, $this->vatBreakdowns()));
    }

    /** Amount due including VAT in cents (BT-112 / BT-115). */
    public function grossTotal(): int
    {
        return $this->netTotal() + $this->vatTotal();
    }
}
