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
 * The sample invoice that pre-fills the form. All data is fictitious:
 * companies, VAT ID, Leitweg-ID and contacts are made up, the IBAN is a public test IBAN.
 * Same data as in the sister project erechnung-demo-dotnet.
 */
final class SampleInvoice
{
    public static function create(DateTimeImmutable $issueDate): Invoice
    {
        return new Invoice(
            number: 'RE-2026-0001',
            issueDate: $issueDate,
            deliveryDate: $issueDate,
            paymentTermDays: 14,
            buyerReference: '04011000-12345-34', // example Leitweg-ID (BT-10)
            seller: new Party(
                name: 'Musterfirma Nord GmbH',
                street: 'Beispielstraße 1',
                postcode: '80331',
                city: 'München',
                email: 'rechnung@musterfirma-nord.example',
                vatId: 'DE123456789',
                contactName: 'Max Muster',
                phone: '+49 89 000000',
            ),
            buyer: new Party(
                name: 'Beispiel Handels AG',
                street: 'Testweg 5',
                postcode: '90402',
                city: 'Nürnberg',
                email: 'rechnungseingang@beispiel-handels.example',
            ),
            lines: [
                new InvoiceLine('1', 'Softwareentwicklung', Money::toScaledQuantity('8'), Unit::Hour, Money::toCents('95.00'), 19),
                new InvoiceLine('2', 'Schnittstelle ERP-Anbindung (Pauschale)', Money::toScaledQuantity('1'), Unit::LumpSum, Money::toCents('1200.00'), 19),
                new InvoiceLine('3', 'Fachbuch „E-Rechnung kompakt“', Money::toScaledQuantity('1'), Unit::Piece, Money::toCents('29.90'), 7),
            ],
            iban: 'DE02120300000000202051', // public test IBAN
            accountHolder: 'Musterfirma Nord GmbH',
            note: 'Demo-Rechnung mit erfundenen Daten.',
        );
    }
}
