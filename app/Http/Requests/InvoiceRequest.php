<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\Invoice;
use App\Data\Unit;
use App\Rules\Iban;
use App\Services\InvoiceFormMapper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates the "Erstellen" form. */
class InvoiceRequest extends FormRequest
{
    public const MAX_LINES = 20;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = ['required', 'string'];

        return [
            'number' => [...$required, 'max:50', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'payment_term_days' => ['required', 'integer', 'between:0,365'],
            'buyer_reference' => [...$required, 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],

            'seller.name' => [...$required, 'max:100'],
            'seller.street' => [...$required, 'max:100'],
            'seller.postcode' => [...$required, 'regex:/^\d{5}$/'],
            'seller.city' => [...$required, 'max:60'],
            'seller.vat_id' => [...$required, 'regex:/^DE\s?\d{9}$/i'],
            'seller.contact_name' => [...$required, 'max:100'],
            'seller.email' => [...$required, 'email', 'max:100'],
            'seller.phone' => [...$required, 'max:30'],

            'buyer.name' => [...$required, 'max:100'],
            'buyer.street' => [...$required, 'max:100'],
            'buyer.postcode' => [...$required, 'regex:/^\d{5}$/'],
            'buyer.city' => [...$required, 'max:60'],
            'buyer.email' => [...$required, 'email', 'max:100'],

            'iban' => [...$required, new Iban()],
            'account_holder' => [...$required, 'max:100'],

            'lines' => ['required', 'array', 'min:1', 'max:' . self::MAX_LINES],
            'lines.*.name' => [...$required, 'max:200'],
            'lines.*.quantity' => ['required', 'decimal:0,4', 'gt:0', 'max:100000'],
            'lines.*.unit' => ['required', Rule::enum(Unit::class)],
            'lines.*.unit_price' => ['required', 'decimal:0,2', 'min:0', 'max:1000000'],
            'lines.*.vat_rate' => ['required', Rule::in(['0', '7', '19'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'number' => 'Rechnungsnummer',
            'issue_date' => 'Rechnungsdatum',
            'delivery_date' => 'Leistungsdatum',
            'payment_term_days' => 'Zahlungsziel',
            'buyer_reference' => 'Käuferreferenz',
            'note' => 'Bemerkung',
            'seller.name' => 'Name (Verkäufer)',
            'seller.street' => 'Straße (Verkäufer)',
            'seller.postcode' => 'PLZ (Verkäufer)',
            'seller.city' => 'Ort (Verkäufer)',
            'seller.vat_id' => 'USt-IdNr.',
            'seller.contact_name' => 'Ansprechpartner',
            'seller.email' => 'E-Mail (Verkäufer)',
            'seller.phone' => 'Telefon',
            'buyer.name' => 'Name (Käufer)',
            'buyer.street' => 'Straße (Käufer)',
            'buyer.postcode' => 'PLZ (Käufer)',
            'buyer.city' => 'Ort (Käufer)',
            'buyer.email' => 'E-Mail (Käufer)',
            'iban' => 'IBAN',
            'account_holder' => 'Kontoinhaber',
            'lines' => 'Positionen',
            'lines.*.name' => 'Bezeichnung',
            'lines.*.quantity' => 'Menge',
            'lines.*.unit' => 'Einheit',
            'lines.*.unit_price' => 'Einzelpreis',
            'lines.*.vat_rate' => 'USt.-Satz',
        ];
    }

    /** Normalises decimal commas ("95,50" → "95.50") before validation. */
    protected function prepareForValidation(): void
    {
        $lines = $this->input('lines');
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $key => $line) {
            foreach (['quantity', 'unit_price'] as $field) {
                if (is_array($line) && isset($line[$field]) && is_string($line[$field])) {
                    $lines[$key][$field] = str_replace(',', '.', trim($line[$field]));
                }
            }
        }

        $this->merge(['lines' => array_values($lines)]);
    }

    public function toInvoice(): Invoice
    {
        return app(InvoiceFormMapper::class)->fromForm($this->validated());
    }
}
