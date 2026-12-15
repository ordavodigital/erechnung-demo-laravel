@use('App\Http\Requests\InvoiceRequest')
@use('App\Support\Money')
@php
    $value = fn (string $key) => data_get($form, $key);
    $lines = array_values($value('lines') ?? []) ?: [['name' => '', 'quantity' => '1', 'unit' => 'H87', 'unit_price' => '', 'vat_rate' => '19']];
@endphp

@extends('layouts.app')

@section('title', 'Rechnung erstellen')

@section('content')
    <h1>Rechnung erstellen</h1>
    <p class="lead">
        Das Formular ist mit Beispieldaten vorbelegt. Ändern Sie, was Sie möchten – die Summen werden
        serverseitig berechnet, die Dateien direkt erzeugt und nicht gespeichert.
    </p>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <strong>Bitte prüfen Sie Ihre Eingaben:</strong>
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ route('create.calculate') }}" class="invoice-form" novalidate>
        @csrf

        <fieldset>
            <legend>Rechnung</legend>
            <div class="grid grid-5">
                <x-field name="number" label="Rechnungsnummer" :value="$value('number')" required />
                <x-field name="issue_date" label="Rechnungsdatum" type="date" :value="$value('issue_date')" required />
                <x-field name="delivery_date" label="Leistungsdatum" type="date" :value="$value('delivery_date')" required />
                <x-field name="payment_term_days" label="Zahlungsziel (Tage)" type="number" min="0" max="365" :value="$value('payment_term_days')" required />
                <x-field name="buyer_reference" label="Käuferreferenz (Leitweg-ID)" :value="$value('buyer_reference')" required
                         hint="BT-10, Pflichtfeld in der XRechnung" />
            </div>
        </fieldset>

        <div class="grid grid-2">
            <fieldset>
                <legend>Verkäufer</legend>
                <x-field name="seller[name]" label="Name" :value="$value('seller.name')" required />
                <x-field name="seller[street]" label="Straße" :value="$value('seller.street')" required />
                <div class="grid grid-postcode">
                    <x-field name="seller[postcode]" label="PLZ" :value="$value('seller.postcode')" inputmode="numeric" required />
                    <x-field name="seller[city]" label="Ort" :value="$value('seller.city')" required />
                </div>
                <x-field name="seller[vat_id]" label="USt-IdNr." :value="$value('seller.vat_id')" required />
                <div class="grid grid-2">
                    <x-field name="seller[contact_name]" label="Ansprechpartner" :value="$value('seller.contact_name')" required />
                    <x-field name="seller[phone]" label="Telefon" type="tel" :value="$value('seller.phone')" required />
                </div>
                <x-field name="seller[email]" label="E-Mail (elektronische Adresse)" type="email" :value="$value('seller.email')" required />
            </fieldset>

            <fieldset>
                <legend>Käufer</legend>
                <x-field name="buyer[name]" label="Name" :value="$value('buyer.name')" required />
                <x-field name="buyer[street]" label="Straße" :value="$value('buyer.street')" required />
                <div class="grid grid-postcode">
                    <x-field name="buyer[postcode]" label="PLZ" :value="$value('buyer.postcode')" inputmode="numeric" required />
                    <x-field name="buyer[city]" label="Ort" :value="$value('buyer.city')" required />
                </div>
                <x-field name="buyer[email]" label="E-Mail (elektronische Adresse)" type="email" :value="$value('buyer.email')" required />

                <h3 class="subheading">Zahlung (SEPA-Überweisung)</h3>
                <x-field name="iban" label="IBAN" :value="$value('iban')" required hint="Beispiel: öffentliche Test-IBAN" />
                <x-field name="account_holder" label="Kontoinhaber" :value="$value('account_holder')" required />
            </fieldset>
        </div>

        <fieldset>
            <legend>Positionen</legend>
            <div class="table-wrap">
                <table class="lines" id="lines">
                    <thead>
                        <tr>
                            <th scope="col" class="col-pos">Pos.</th>
                            <th scope="col">Bezeichnung</th>
                            <th scope="col" class="col-num">Menge</th>
                            <th scope="col">Einheit</th>
                            <th scope="col" class="col-num">Einzelpreis (€)</th>
                            <th scope="col">USt.</th>
                            <th scope="col"><span class="visually-hidden">Aktion</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lines as $index => $line)
                            @include('partials.line-row', ['index' => $index, 'line' => $line])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template id="line-template">
                @include('partials.line-row', ['index' => '__INDEX__', 'line' => ['name' => '', 'quantity' => '1', 'unit' => 'H87', 'unit_price' => '', 'vat_rate' => '19']])
            </template>
            <button type="button" class="button button-secondary" id="add-line"
                    data-max="{{ InvoiceRequest::MAX_LINES }}">+ Position hinzufügen</button>
        </fieldset>

        <fieldset>
            <legend>Bemerkung</legend>
            <x-field name="note" label="Bemerkung (optional)" :value="$value('note')" />
        </fieldset>

        <section class="totals-panel" aria-live="polite">
            <h2>Summen</h2>
            @if ($invoice)
                <table class="totals">
                    <tr><th scope="row">Summe netto</th><td>{{ Money::format($invoice->netTotal()) }}</td></tr>
                    @foreach ($invoice->vatBreakdowns() as $vat)
                        <tr>
                            <th scope="row">USt. {{ $vat->rate }} % auf {{ Money::format($vat->taxableAmount) }}</th>
                            <td>{{ Money::format($vat->taxAmount) }}</td>
                        </tr>
                    @endforeach
                    <tr class="grand"><th scope="row">Rechnungsbetrag</th><td>{{ Money::format($invoice->grossTotal()) }}</td></tr>
                </table>
                <p class="muted">Fällig am {{ $invoice->dueDate()->format('d.m.Y') }} · {{ $invoice->paymentTerms() }}</p>
            @else
                <p class="muted">Die Summen werden nach „Summen berechnen“ angezeigt.</p>
            @endif

            <div class="actions">
                <button type="submit" class="button button-secondary" formaction="{{ route('create.calculate') }}">Summen berechnen</button>
                <button type="submit" class="button" formaction="{{ route('create.xrechnung') }}">XRechnung (XML) herunterladen</button>
                <button type="submit" class="button" formaction="{{ route('create.zugferd') }}">ZUGFeRD (PDF) herunterladen</button>
            </div>
            <p class="muted small"><a href="{{ route('create') }}">Beispieldaten wiederherstellen</a></p>
        </section>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/invoice-form.js') }}" defer></script>
@endpush
