<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Invoice;
use App\Data\InvoiceLine;
use App\Data\Party;
use App\Data\Unit;
use App\Support\Money;
use DateTimeImmutable;

/**
 * Converts between the flat form fields of the "Erstellen" page and the {@see Invoice} model.
 * The input passed to {@see self::fromForm()} must already be validated.
 */
final class InvoiceFormMapper
{
    /** @return array<string, mixed> */
    public function toForm(Invoice $invoice): array
    {
        return [
            'number' => $invoice->number,
            'issue_date' => $invoice->issueDate->format('Y-m-d'),
            'delivery_date' => $invoice->deliveryDate->format('Y-m-d'),
            'payment_term_days' => (string) $invoice->paymentTermDays,
            'buyer_reference' => $invoice->buyerReference,
            'note' => $invoice->note,
            'seller' => [
                'name' => $invoice->seller->name,
                'street' => $invoice->seller->street,
                'postcode' => $invoice->seller->postcode,
                'city' => $invoice->seller->city,
                'vat_id' => $invoice->seller->vatId,
                'contact_name' => $invoice->seller->contactName,
                'email' => $invoice->seller->email,
                'phone' => $invoice->seller->phone,
            ],
            'buyer' => [
                'name' => $invoice->buyer->name,
                'street' => $invoice->buyer->street,
                'postcode' => $invoice->buyer->postcode,
                'city' => $invoice->buyer->city,
                'email' => $invoice->buyer->email,
            ],
            'iban' => $invoice->iban,
            'account_holder' => $invoice->accountHolder,
            'lines' => array_map(fn (InvoiceLine $line) => [
                'name' => $line->name,
                'quantity' => rtrim(rtrim(number_format(Money::quantityToFloat($line->scaledQuantity), 4, '.', ''), '0'), '.'),
                'unit' => $line->unit->value,
                'unit_price' => number_format(Money::toFloat($line->unitPriceCents), 2, '.', ''),
                'vat_rate' => (string) $line->vatRate,
            ], $invoice->lines),
        ];
    }

    /** @param  array<string, mixed>  $data  validated form data */
    public function fromForm(array $data): Invoice
    {
        $lines = [];
        foreach (array_values($data['lines']) as $index => $line) {
            $lines[] = new InvoiceLine(
                id: (string) ($index + 1),
                name: trim($line['name']),
                scaledQuantity: Money::toScaledQuantity($line['quantity']),
                unit: Unit::from($line['unit']),
                unitPriceCents: Money::toCents($line['unit_price']),
                vatRate: (int) $line['vat_rate'],
            );
        }

        return new Invoice(
            number: trim($data['number']),
            issueDate: new DateTimeImmutable($data['issue_date']),
            deliveryDate: new DateTimeImmutable($data['delivery_date']),
            paymentTermDays: (int) $data['payment_term_days'],
            buyerReference: trim($data['buyer_reference']),
            seller: new Party(
                name: trim($data['seller']['name']),
                street: trim($data['seller']['street']),
                postcode: trim($data['seller']['postcode']),
                city: trim($data['seller']['city']),
                email: trim($data['seller']['email']),
                vatId: strtoupper(str_replace(' ', '', $data['seller']['vat_id'])),
                contactName: trim($data['seller']['contact_name']),
                phone: trim($data['seller']['phone']),
            ),
            buyer: new Party(
                name: trim($data['buyer']['name']),
                street: trim($data['buyer']['street']),
                postcode: trim($data['buyer']['postcode']),
                city: trim($data['buyer']['city']),
                email: trim($data['buyer']['email']),
            ),
            lines: $lines,
            iban: strtoupper(str_replace(' ', '', $data['iban'])),
            accountHolder: trim($data['account_holder']),
            note: filled($data['note'] ?? null) ? trim($data['note']) : null,
        );
    }
}
