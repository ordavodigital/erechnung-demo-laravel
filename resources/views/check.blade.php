@use('App\Data\Unit')
@use('App\Http\Requests\CheckInvoiceRequest')
@use('App\Support\Format')
@use('App\Validation\ValidationStatus')

@extends('layouts.app')

@section('title', 'E-Rechnung prüfen')

@section('content')
    <h1>Eingehende E-Rechnung prüfen</h1>
    <p class="lead">
        Laden Sie eine XRechnung (XML) oder eine ZUGFeRD-/Factur-X-PDF hoch. Die Rechnung wird lesbar angezeigt
        und mit dem offiziellen KoSIT-Validator (XRechnung 3.0) geprüft. Die Datei wird nicht gespeichert.
    </p>

    <section class="upload-panel">
        <form method="post" action="{{ route('check.upload') }}" enctype="multipart/form-data" class="upload-form">
            @csrf
            <div class="field">
                <label for="invoice">Datei (XML oder PDF, max. {{ CheckInvoiceRequest::MAX_KILOBYTES / 1024 }} MB)</label>
                <input id="invoice" name="invoice" type="file" accept=".xml,.pdf,application/xml,text/xml,application/pdf" required
                       @error('invoice') aria-invalid="true" @enderror>
                @error('invoice')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </div>
            <button type="submit" class="button">Prüfen</button>
        </form>

        <div class="samples">
            <span class="muted">Oder ein Beispiel laden:</span>
            @foreach ($samples as $key => $sample)
                <form method="post" action="{{ route('check.sample', $key) }}">
                    @csrf
                    <button type="submit" class="button button-secondary button-small">{{ $sample['label'] }}</button>
                </form>
            @endforeach
        </div>
    </section>

    @isset($readError)
        <div class="alert alert-error" role="alert">
            <strong>{{ $fileName }}</strong> konnte nicht gelesen werden: {{ $readError }}
        </div>
    @endisset

    @isset($invoice)
        {{-- Validation result first: it is the answer to "is this invoice okay?" --}}
        <section class="result" aria-labelledby="result-heading">
            <h2 id="result-heading" class="visually-hidden">Prüfergebnis</h2>
            @if ($result->status === ValidationStatus::Acceptable)
                <div class="status status-ok" role="status">
                    <span class="status-icon" aria-hidden="true">✓</span>
                    <div>
                        <strong>Gültig – {{ count($result->errors()) }} Fehler, {{ count($result->warnings()) }} Warnungen</strong>
                        <span>{{ $fileName }} · Prüfszenario: {{ $result->scenario }}</span>
                    </div>
                </div>
            @elseif ($result->status === ValidationStatus::Rejected)
                <div class="status status-error" role="status">
                    <span class="status-icon" aria-hidden="true">✕</span>
                    <div>
                        <strong>Ungültig – {{ count($result->errors()) }} Fehler, {{ count($result->warnings()) }} Warnungen</strong>
                        <span>{{ $fileName }}@if ($result->scenario) · Prüfszenario: {{ $result->scenario }}@endif</span>
                    </div>
                </div>
            @else
                <div class="status status-unavailable" role="status">
                    <span class="status-icon" aria-hidden="true">!</span>
                    <div>
                        <strong>Prüfung nicht möglich</strong>
                        <span>{{ $result->unavailableReason }} Die Rechnung wird trotzdem angezeigt.</span>
                    </div>
                </div>
            @endif

            @if ($result->messages)
                <table class="messages">
                    <thead><tr><th scope="col">Stufe</th><th scope="col">Regel</th><th scope="col">Beschreibung</th></tr></thead>
                    <tbody>
                        @foreach ($result->messages as $message)
                            <tr class="level-{{ $message->level }}">
                                <td>{{ ['error' => 'Fehler', 'warning' => 'Warnung', 'information' => 'Hinweis'][$message->level] ?? $message->level }}</td>
                                <td><code>{{ $message->code }}</code></td>
                                <td>{{ $message->text }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="invoice-view" aria-labelledby="invoice-heading">
            <header class="invoice-view-header">
                <div>
                    <h2 id="invoice-heading">Rechnung {{ $invoice->number ?? '–' }}</h2>
                    <p class="muted">{{ $invoice->format }} · gelesen aus {{ $invoice->sourceType }}</p>
                </div>
                <dl class="facts-list">
                    <div><dt>Rechnungsdatum</dt><dd>{{ Format::date($invoice->issueDate) }}</dd></div>
                    <div><dt>Fällig am</dt><dd>{{ Format::date($invoice->payment['dueDate']) }}</dd></div>
                    <div><dt>Käuferreferenz</dt><dd>{{ $invoice->buyerReference ?? '–' }}</dd></div>
                </dl>
            </header>

            <div class="grid grid-2">
                <div class="party">
                    <h3>Rechnungssteller</h3>
                    <p>
                        <strong>{{ $invoice->seller['name'] ?? '–' }}</strong><br>
                        {{ $invoice->seller['street'] }}<br>
                        {{ $invoice->seller['postcode'] }} {{ $invoice->seller['city'] }} {{ $invoice->seller['country'] }}
                    </p>
                    <p class="muted">
                        @if ($invoice->seller['vatId']) USt-IdNr. {{ $invoice->seller['vatId'] }}<br>@endif
                        @if ($invoice->seller['contact']) {{ $invoice->seller['contact'] }}@if ($invoice->seller['phone']), {{ $invoice->seller['phone'] }}@endif<br>@endif
                        @if ($invoice->seller['email']) {{ $invoice->seller['email'] }}@endif
                    </p>
                </div>
                <div class="party">
                    <h3>Empfänger</h3>
                    <p>
                        <strong>{{ $invoice->buyer['name'] ?? '–' }}</strong><br>
                        {{ $invoice->buyer['street'] }}<br>
                        {{ $invoice->buyer['postcode'] }} {{ $invoice->buyer['city'] }} {{ $invoice->buyer['country'] }}
                    </p>
                    @if ($invoice->buyer['email'])
                        <p class="muted">{{ $invoice->buyer['email'] }}</p>
                    @endif
                </div>
            </div>

            <div class="table-wrap">
                <table class="positions">
                    <thead>
                        <tr>
                            <th scope="col">Pos.</th>
                            <th scope="col">Bezeichnung</th>
                            <th scope="col" class="col-num">Menge</th>
                            <th scope="col">Einheit</th>
                            <th scope="col" class="col-num">Einzelpreis</th>
                            <th scope="col" class="col-num">USt.</th>
                            <th scope="col" class="col-num">Betrag</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->lines as $line)
                            <tr>
                                <td>{{ $line['id'] }}</td>
                                <td>{{ $line['name'] }}</td>
                                <td class="col-num">{{ Format::number($line['quantity']) }}</td>
                                <td>{{ Unit::labelFor($line['unit']) }}</td>
                                <td class="col-num">{{ Format::amount($line['unitPrice'], $invoice->currency) }}</td>
                                <td class="col-num">{{ Format::percent($line['vatRate']) }}</td>
                                <td class="col-num">{{ Format::amount($line['netAmount'], $invoice->currency) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="muted">Keine Positionen enthalten.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid grid-2 invoice-bottom">
                <div>
                    <h3>Zahlungsinformationen</h3>
                    <dl class="facts-list">
                        <div><dt>IBAN</dt><dd>{{ Format::iban($invoice->payment['iban']) }}</dd></div>
                        <div><dt>Kontoinhaber</dt><dd>{{ $invoice->payment['accountHolder'] ?? '–' }}</dd></div>
                        <div><dt>Zahlungsbedingungen</dt><dd>{{ $invoice->payment['terms'] ?? '–' }}</dd></div>
                    </dl>
                    @foreach ($invoice->notes as $note)
                        <p class="muted">{{ $note }}</p>
                    @endforeach
                </div>
                <table class="totals">
                    <tr><th scope="row">Summe netto</th><td>{{ Format::amount($invoice->totals['net'], $invoice->currency) }}</td></tr>
                    @foreach ($invoice->taxes as $tax)
                        <tr>
                            <th scope="row">USt. {{ Format::percent($tax['rate']) }} auf {{ Format::amount($tax['basis'], $invoice->currency) }}</th>
                            <td>{{ Format::amount($tax['amount'], $invoice->currency) }}</td>
                        </tr>
                    @endforeach
                    <tr class="grand"><th scope="row">Rechnungsbetrag</th><td>{{ Format::amount($invoice->totals['gross'], $invoice->currency) }}</td></tr>
                    @if ($invoice->totals['due'] !== null && $invoice->totals['due'] !== $invoice->totals['gross'])
                        <tr><th scope="row">Zahlbetrag</th><td>{{ Format::amount($invoice->totals['due'], $invoice->currency) }}</td></tr>
                    @endif
                </table>
            </div>
        </section>
    @endisset
@endsection
