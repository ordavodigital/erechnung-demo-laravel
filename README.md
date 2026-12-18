# E-Rechnung-Demo mit Laravel – erstellen, einlesen, prüfen

Kleine Web-Anwendung mit **Laravel 13** und **PHP 8.5**, die zwei Dinge zeigt:

1. **Rechnung erstellen** – Formular ausfüllen und als **XRechnung** (XML) oder **ZUGFeRD** (PDF/A-3 mit eingebettetem XML) herunterladen.
2. **Eingehende E-Rechnung prüfen** – XML oder ZUGFeRD-PDF hochladen, lesbar anzeigen und mit dem
   **offiziellen KoSIT-Validator** prüfen.

<p align="center">
  <img src="docs/images/startseite.png" width="720" alt="Startseite der E-Rechnung-Demo mit den Funktionen Erstellen und Prüfen">
</p>

## Worum geht es?

Eine **E-Rechnung** im Sinne des § 14 UStG ist eine Rechnung in einem strukturierten, maschinenlesbaren Format nach
der europäischen Norm EN 16931. **XRechnung** ist der deutsche Standard dafür (reines XML, hier in der CII-Syntax).
**ZUGFeRD** verbindet ein lesbares PDF mit demselben XML als Anhang. Seit 2025 müssen alle Unternehmen solche
Rechnungen empfangen können – viele können die Dateien aber nicht öffnen. Genau das zeigt die Funktion „Prüfen“.

### Pflichtfristen in Deutschland (B2B, kurz)

| Ab | Pflicht |
|---|---|
| 01.01.2025 | Alle Unternehmen müssen E-Rechnungen **empfangen** können. |
| 01.01.2027 | **Ausstellung** von E-Rechnungen für Unternehmen mit mehr als 800.000 € Vorjahresumsatz. |
| 01.01.2028 | **Ausstellung** für alle übrigen Unternehmen. |

## Funktionen

### Rechnung erstellen (`/erstellen`)

- Formular, vorbelegt mit Beispieldaten (Verkäufer, Käufer, Leitweg-ID, drei Positionen mit 19 % und 7 % USt.)
- Positionen hinzufügen und entfernen (schlichtes JavaScript, kein Framework)
- Serverseitige Validierung (Pflichtfelder, Beträge, Steuersätze 0/7/19 %, IBAN-Prüfziffer)
- Summen werden serverseitig berechnet – mit Ganzzahlen in Cent, ohne Rundungsfehler durch Gleitkommazahlen
- Download als **XRechnung 3.0 (CII)** oder **ZUGFeRD-PDF** (PDF/A-3b, Profil XRECHNUNG, sichtbare Rechnungsseite)

<p align="center">
  <img src="docs/images/erstellen.png" width="720" alt="Formular „Rechnung erstellen“ mit Positionen, Summen und Download-Buttons">
</p>

### Eingehende E-Rechnung prüfen (`/pruefen`)

- Upload von XML oder ZUGFeRD-/Factur-X-PDF (max. 5 MB); bei PDF wird das eingebettete XML ausgelesen
- Lesbare Ansicht: Rechnungssteller, Empfänger, Positionen, Summen, Zahlungsinformationen
- Prüfung mit dem **KoSIT-Validator** (XRechnung 3.0.2): grün „gültig“ oder Liste der Fehler mit Regel-ID und Text
- Beispieldateien zum sofortigen Ausprobieren (gültige XRechnung, fehlerhafte XRechnung, gültige ZUGFeRD-PDF)

| Gültige Rechnung | Rechnung mit Fehlern |
|---|---|
| <img src="docs/images/pruefen-gueltig.png" alt="Prüfergebnis: gültig – 0 Fehler, 0 Warnungen"> | <img src="docs/images/pruefen-fehlerhaft.png" alt="Prüfergebnis: ungültig – 3 Fehler mit Regel-IDs BR-CO-15, BR-CO-16 und BR-DE-15"> |

### Datenschutz und Sicherheit

- Hochgeladene Dateien werden **nicht gespeichert**: Sie werden im Speicher gelesen; für den Validator wird das XML
  kurz in ein temporäres Verzeichnis geschrieben und danach sofort gelöscht.
- Nur `.xml` und `.pdf`, Prüfung von Dateiendung **und** Inhalt, Größenlimit 5 MB.
- XML wird sicher verarbeitet: Dokumente mit DTD/Entity-Deklarationen werden abgelehnt (kein XXE), kein Netzwerkzugriff beim Parsen.
- Keine Datenbank, keine externen CDNs, keine Tracker; Cookies nur für Sitzung und CSRF-Schutz.

## Installation

Voraussetzungen: **PHP 8.3+** (entwickelt mit 8.5) mit den Erweiterungen `dom`, `fileinfo`, `gd`, `mbstring`,
`openssl`, `zip`; **Composer**; für die Prüfung zusätzlich **Java 11+**.

```bash
git clone https://github.com/ordavodigital/erechnung-demo-laravel.git
cd erechnung-demo-laravel
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
php artisan serve
```

Dann <http://127.0.0.1:8000> öffnen.

### Validator herunterladen

Der KoSIT-Validator und die XRechnung-Prüfregeln werden nicht mit eingecheckt. Einmalig nach `tools/` laden
(Validator 1.6.3, Konfiguration XRechnung 3.0.2, Release 2026-08-31):

```bash
curl -L -o tools/validator-1.6.3-standalone.jar \
  https://github.com/itplr-kosit/validator/releases/download/v1.6.3/validator-1.6.3-standalone.jar
curl -L -o tools/xrechnung-config.zip \
  https://github.com/itplr-kosit/validator-configuration-xrechnung/releases/download/v2026-08-31/xrechnung-3.0.2-validator-configuration-2026-08-31.zip
unzip tools/xrechnung-config.zip -d tools/xrechnung-config     # Windows: Expand-Archive
```

Die Pfade stehen in der `.env`:

```dotenv
JAVA_BINARY=java
KOSIT_VALIDATOR_JAR=tools/validator-1.6.3-standalone.jar
KOSIT_CONFIG_DIR=tools/xrechnung-config
KOSIT_TIMEOUT=60
```

Ohne Java oder Validator funktioniert die Anwendung weiter; die Seite „Prüfen“ zeigt dann einen Hinweis statt des Prüfergebnisses.
Eine Prüfung dauert etwa 15 Sekunden, weil der Validator bei jedem Aufruf neu startet.

### Beispieldateien neu erzeugen

```bash
php artisan app:generate-samples
```

## Tests

```bash
php artisan test
```

36 Tests prüfen u. a. die Summen (Netto, USt. je Satz, Brutto), das Wiedereinlesen des erzeugten XML,
das eingebettete XML in der PDF, die Ablehnung falscher und zu großer Dateien sowie XXE-Schutz.
Der KoSIT-Aufruf ist hinter dem Interface `App\Contracts\InvoiceValidator` gekapselt und wird in den Tests gemockt.

Zusätzlich manuell geprüft: Beide über `/erstellen` erzeugten Dateien wurden über `/pruefen` hochgeladen –
beide „gültig – 0 Fehler, 0 Warnungen“ (Szenario *EN16931 XRechnung (CII)*).

## Aufbau

```
app/Data/                    Rechnungsmodell (bibliotheksunabhängig), Beträge in Cent
app/Services/
  SampleInvoice.php          Beispieldaten (eine Stelle zum Anpassen)
  EInvoiceWriter.php         XRechnung und ZUGFeRD-PDF erzeugen
  EInvoiceReader.php         XML/PDF einlesen, sicheres XML-Parsing
  InvoicePdfRenderer.php     sichtbare Rechnungsseite (Blade + mPDF)
app/Validation/              KoSIT-Validator (Prozessaufruf, Berichtsauswertung)
app/Http/                    Controller und Form-Requests (Validierung)
resources/views/             Blade-Templates, public/css/app.css (ohne Build-Schritt)
samples/                     Beispieldateien für „Beispiel laden“
```

Verwendete Bibliotheken: [horstoeko/invoicesuite](https://github.com/horstoeko/invoicesuite) 0.1.5 (MIT, offizieller
Nachfolger von horstoeko/zugferd) und [mPDF](https://github.com/mpdf/mpdf) 8.3.2 (GPL-2.0-only, für die sichtbare PDF-Seite).
Die Versionen sind bewusst exakt gepinnt.

## Hinweise

- **Demo mit erfundenen Daten.** Firmen, USt-IdNr., Leitweg-ID und Kontakte sind ausgedacht; die IBAN ist eine öffentliche Test-IBAN.
- **Keine Steuer- oder Rechtsberatung.** Das Projekt zeigt die Technik, ersetzt aber keine Prüfung im Einzelfall.
- **Lizenzen:** Der Code dieses Repositories steht unter MIT. Die Abhängigkeit mPDF (von InvoiceSuite vorausgesetzt)
  steht unter GPL-2.0-only; wer die Anwendung **zusammen mit** ihren Abhängigkeiten weitergibt, muss deren Lizenzbedingungen beachten.
- Die KoSIT-Prüfung bezieht sich auf das XML. Die PDF/A-Konformität der PDF selbst wird nicht geprüft;
  für den Produktiveinsatz empfiehlt sich zusätzlich z. B. [veraPDF](https://verapdf.org/).
- Schwesterprojekt mit .NET: <https://github.com/ordavodigital/erechnung-demo-dotnet>
- Schwesterprojekt E-Rechnung → DATEV-Export (EXTF-Buchungsstapel): <https://github.com/ordavodigital/erechnung-datev-dotnet>

## Kontakt

**Ordavo Digital** · <https://ordavodigital.de> · kontakt@ordavodigital.de

---

## English summary

A small **Laravel 13 / PHP 8.5** web app that **creates** German e-invoices (XRechnung 3.0 as CII XML and ZUGFeRD as
PDF/A-3 with the embedded XML) and **checks incoming** ones: upload an XML or ZUGFeRD PDF, see it in readable form and
validate it with the official **KoSIT validator** (rule IDs and messages for every finding). Uploaded files are not stored,
XML is parsed safely (no DTDs/XXE), and there is no database, CDN or tracking. Setup: `composer install`, copy `.env.example`
to `.env`, `php artisan key:generate`, download the validator into `tools/` (see above), `php artisan serve`.
Run `php artisan test` for the test suite. All data is fictitious; this is not tax advice. Licensed under MIT.
Sister project in .NET: <https://github.com/ordavodigital/erechnung-demo-dotnet>
Sister project for the DATEV export (EXTF): <https://github.com/ordavodigital/erechnung-datev-dotnet>
