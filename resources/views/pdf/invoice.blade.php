@use('App\Support\Money')
@php
    /** @var \App\Data\Invoice $invoice */
    $seller = $invoice->seller;
    $buyer = $invoice->buyer;
    $iban = trim(chunk_split($invoice->iban, 4, ' '));
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 9.5pt; color: #1d2733; }
    .navy { color: #1F3A5F; }
    .muted { color: #5b6573; }
    .header td { vertical-align: bottom; }
    .seller-name { font-size: 16pt; font-weight: bold; color: #1F3A5F; }
    .doc-title { font-size: 20pt; font-weight: bold; color: #1F3A5F; text-align: right; }
    .rule { border-bottom: 1.5pt solid #F28C28; margin: 4pt 0 26pt; }
    .sender { font-size: 7pt; color: #5b6573; border-bottom: 0.5pt solid #9aa3ad; padding-bottom: 2pt; }
    .facts td { padding: 1.5pt 0; }
    .facts .label { color: #5b6573; padding-right: 14pt; }
    .facts .value { font-weight: bold; text-align: right; }
    h2 { font-size: 13pt; margin: 28pt 0 4pt; }
    table.lines { width: 100%; border-collapse: collapse; margin-top: 10pt; font-size: 9pt; }
    table.lines th { background: #1F3A5F; color: #ffffff; font-weight: bold; padding: 5pt 3pt; text-align: left; }
    table.lines td { padding: 5pt 3pt; border-bottom: 0.5pt solid #d9dde2; vertical-align: top; }
    .num, table.lines th.num { text-align: right; }
    table.layout { width: 100%; border-collapse: collapse; margin-top: 10pt; }
    table.totals { width: 100%; border-collapse: collapse; }
    table.totals td { padding: 2.5pt 3pt; }
    table.totals tr.grand td { border-top: 1pt solid #1F3A5F; font-weight: bold; font-size: 11pt; padding-top: 5pt; }
    .sender { margin-bottom: 6pt; }
    .payment { margin-top: 22pt; }
    .payment h3 { font-size: 10pt; margin: 0 0 4pt; color: #1F3A5F; }
    .footer { font-size: 7pt; color: #5b6573; border-top: 0.5pt solid #9aa3ad; padding-top: 4pt; }
    .footer td { vertical-align: top; width: 33%; }
</style>
</head>
<body>

<htmlpagefooter name="footer">
    <table class="footer" width="100%">
        <tr>
            <td>{{ $seller->name }}<br>{{ $seller->street }}<br>{{ $seller->postcode }} {{ $seller->city }}</td>
            <td>Kontakt: {{ $seller->contactName }}<br>{{ $seller->email }}<br>{{ $seller->phone }}</td>
            <td>USt-IdNr.: {{ $seller->vatId }}<br>IBAN: {{ $iban }}</td>
        </tr>
    </table>
</htmlpagefooter>
<sethtmlpagefooter name="footer" value="on" />

<table class="header" width="100%">
    <tr>
        <td class="seller-name">{{ $seller->name }}</td>
        <td class="doc-title">RECHNUNG</td>
    </tr>
</table>
<div class="rule"></div>

<table width="100%">
    <tr>
        <td width="55%" style="vertical-align: top;">
            <div class="sender">{{ $seller->name }} · {{ $seller->street }} · {{ $seller->postcode }} {{ $seller->city }}</div>
            <p style="font-size: 10.5pt; line-height: 1.4;">
                {{ $buyer->name }}<br>{{ $buyer->street }}<br>{{ $buyer->postcode }} {{ $buyer->city }}
            </p>
        </td>
        <td width="45%" style="vertical-align: top;">
            <table class="facts" width="100%">
                <tr><td class="label">Rechnungsnummer</td><td class="value">{{ $invoice->number }}</td></tr>
                <tr><td class="label">Rechnungsdatum</td><td class="value">{{ $invoice->issueDate->format('d.m.Y') }}</td></tr>
                <tr><td class="label">Leistungsdatum</td><td class="value">{{ $invoice->deliveryDate->format('d.m.Y') }}</td></tr>
                <tr><td class="label">Fällig am</td><td class="value">{{ $invoice->dueDate()->format('d.m.Y') }}</td></tr>
                <tr><td class="label">Käuferreferenz</td><td class="value">{{ $invoice->buyerReference }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<h2>Rechnung {{ $invoice->number }}</h2>
<p>Für die folgenden Leistungen stellen wir Ihnen in Rechnung:</p>

{{-- Column widths in mm (170 mm text width); amounts never wrap. --}}
<table class="lines">
    <thead>
        <tr>
            <th style="width: 10mm;">Pos.</th>
            <th>Bezeichnung</th>
            <th class="num" style="width: 16mm;" nowrap>Menge</th>
            <th style="width: 18mm;" nowrap>Einheit</th>
            <th class="num" style="width: 25mm;" nowrap>Einzelpreis</th>
            <th class="num" style="width: 12mm;" nowrap>USt.</th>
            <th class="num" style="width: 25mm;" nowrap>Betrag</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($invoice->lines as $line)
            <tr>
                <td>{{ $line->id }}</td>
                <td>{{ $line->name }}</td>
                <td class="num" nowrap>{{ Money::formatQuantity($line->scaledQuantity) }}</td>
                <td nowrap>{{ $line->unit->label() }}</td>
                <td class="num" nowrap>{{ Money::format($line->unitPriceCents) }}</td>
                <td class="num" nowrap>{{ $line->vatRate }} %</td>
                <td class="num" nowrap>{{ Money::format($line->netAmount()) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="layout">
    <tr>
        <td style="width: 45%;"></td>
        <td style="width: 55%;">
            <table class="totals">
                <tr><td nowrap>Summe netto</td><td class="num" nowrap>{{ Money::format($invoice->netTotal()) }}</td></tr>
                @foreach ($invoice->vatBreakdowns() as $vat)
                    <tr>
                        <td nowrap>USt. {{ $vat->rate }} % auf {{ Money::format($vat->taxableAmount) }}</td>
                        <td class="num" nowrap>{{ Money::format($vat->taxAmount) }}</td>
                    </tr>
                @endforeach
                <tr class="grand"><td nowrap>Rechnungsbetrag</td><td class="num" nowrap>{{ Money::format($invoice->grossTotal()) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="payment">
    <h3>Zahlungsinformationen</h3>
    {{ $invoice->paymentTerms() }}<br>
    Bitte überweisen Sie {{ Money::format($invoice->grossTotal()) }} bis zum {{ $invoice->dueDate()->format('d.m.Y') }} per SEPA-Überweisung.<br>
    Kontoinhaber: {{ $invoice->accountHolder }}<br>
    IBAN: {{ $iban }}<br>
    Verwendungszweck: {{ $invoice->number }}
</div>

@if ($invoice->note)
    <p class="muted" style="margin-top: 16pt; font-size: 8pt;">{{ $invoice->note }}</p>
@endif

</body>
</html>
