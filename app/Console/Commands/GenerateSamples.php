<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\EInvoiceWriter;
use App\Services\SampleInvoice;
use DateTimeImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;

/**
 * Writes the sample files offered on the "Prüfen" page:
 * a valid XRechnung, a deliberately broken XRechnung and a valid ZUGFeRD PDF.
 */
class GenerateSamples extends Command
{
    protected $signature = 'app:generate-samples {--date=2026-12-15 : Invoice date of the samples (YYYY-MM-DD)}';

    protected $description = 'Generate the sample e-invoices in samples/';

    public function handle(EInvoiceWriter $writer): int
    {
        $invoice = SampleInvoice::create(new DateTimeImmutable($this->option('date')));
        $directory = base_path('samples');
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $valid = $writer->xrechnung($invoice);
        file_put_contents("{$directory}/xrechnung-gueltig.xml", $valid);
        file_put_contents("{$directory}/xrechnung-fehlerhaft.xml", $this->breakInvoice($valid));
        file_put_contents("{$directory}/zugferd-gueltig.pdf", $writer->zugferdPdf($invoice));

        $this->components->info('Samples written to samples/.');

        return self::SUCCESS;
    }

    /**
     * Introduces typical mistakes: missing buyer reference (Leitweg-ID) and a grand total
     * that does not match net amount plus VAT.
     */
    private function breakInvoice(string $xml): string
    {
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml, LIBXML_NONET);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');

        foreach ($xpath->query('//ram:ApplicableHeaderTradeAgreement/ram:BuyerReference') as $node) {
            $node->parentNode->removeChild($node);
        }
        foreach ($xpath->query('//ram:SpecifiedTradeSettlementHeaderMonetarySummation/ram:GrandTotalAmount') as $node) {
            $node->nodeValue = '2346.39';
        }

        return (string) $dom->saveXML();
    }
}
