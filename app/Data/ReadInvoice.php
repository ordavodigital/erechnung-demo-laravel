<?php

declare(strict_types=1);

namespace App\Data;

use DateTimeInterface;

/**
 * An incoming e-invoice as read from a file, for display.
 *
 * Unlike {@see Invoice} it is tolerant: incoming invoices may use units, tax categories
 * or amounts the form does not offer, so values are kept as read.
 */
final readonly class ReadInvoice
{
    /**
     * @param  array{name: ?string, street: ?string, postcode: ?string, city: ?string, country: ?string, vatId: ?string, email: ?string, contact: ?string, phone: ?string}  $seller
     * @param  array{name: ?string, street: ?string, postcode: ?string, city: ?string, country: ?string, email: ?string}  $buyer
     * @param  list<array{id: ?string, name: ?string, quantity: ?float, unit: ?string, unitPrice: ?float, vatRate: ?float, netAmount: ?float}>  $lines
     * @param  list<array{category: ?string, rate: ?float, basis: ?float, amount: ?float}>  $taxes
     * @param  array{net: ?float, taxBasis: ?float, tax: ?float, gross: ?float, due: ?float}  $totals
     * @param  array{iban: ?string, accountHolder: ?string, terms: ?string, dueDate: ?DateTimeInterface}  $payment
     * @param  list<string>  $notes
     */
    public function __construct(
        public string $format,
        public string $sourceType,
        public ?string $number,
        public ?DateTimeInterface $issueDate,
        public ?string $currency,
        public ?string $buyerReference,
        public array $seller,
        public array $buyer,
        public array $lines,
        public array $taxes,
        public array $totals,
        public array $payment,
        public array $notes,
        public string $xml,
    ) {}
}
