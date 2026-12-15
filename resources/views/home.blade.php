@extends('layouts.app')

@section('title', 'Start')

@section('content')
    <section class="hero">
        <h1>E-Rechnungen erstellen, lesen und prüfen</h1>
        <p class="lead">
            Seit dem 01.01.2025 müssen alle Unternehmen in Deutschland E-Rechnungen empfangen können –
            ab 2027 bzw. 2028 auch ausstellen. Diese Demo zeigt beides: Sie erzeugt eine XRechnung und eine
            ZUGFeRD-Rechnung und macht eingehende E-Rechnungen lesbar, geprüft mit dem offiziellen KoSIT-Validator.
        </p>
    </section>

    <section class="cards" aria-label="Funktionen">
        <article class="card">
            <h2>Rechnung erstellen</h2>
            <p>
                Formular ausfüllen (vorbelegt mit Beispieldaten), Summen berechnen lassen und als
                <strong>XRechnung (XML)</strong> oder <strong>ZUGFeRD (PDF mit eingebettetem XML)</strong> herunterladen.
            </p>
            <a class="button" href="{{ route('create') }}">Zum Formular</a>
        </article>

        <article class="card">
            <h2>Eingehende E-Rechnung prüfen</h2>
            <p>
                XML- oder ZUGFeRD-PDF hochladen: Die Rechnung wird lesbar angezeigt und gegen die offiziellen
                Regeln (EN 16931, XRechnung 3.0) geprüft. Beispieldateien sind dabei.
            </p>
            <a class="button" href="{{ route('check') }}">Datei prüfen</a>
        </article>
    </section>

    <section class="facts">
        <h2>Wichtige Fristen (B2B, Deutschland)</h2>
        <dl class="timeline">
            <div><dt>01.01.2025</dt><dd>Alle Unternehmen müssen E-Rechnungen <strong>empfangen</strong> können.</dd></div>
            <div><dt>01.01.2027</dt><dd><strong>Ausstellung</strong> für Unternehmen mit mehr als 800.000 € Vorjahresumsatz.</dd></div>
            <div><dt>01.01.2028</dt><dd><strong>Ausstellung</strong> für alle übrigen Unternehmen.</dd></div>
        </dl>
        <p class="muted">Hochgeladene Dateien werden nur für die Prüfung verarbeitet und nicht gespeichert.</p>
    </section>
@endsection
