<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Invoice;
use App\Exceptions\UnreadableInvoiceException;
use App\Services\EInvoiceReader;
use App\Services\EInvoiceWriter;
use App\Services\SampleInvoice;
use DateTimeImmutable;
use horstoeko\invoicesuite\InvoiceSuitePdfDocumentReader;
use Tests\TestCase;

class EInvoiceRoundTripTest extends TestCase
{
    private Invoice $invoice;

    private EInvoiceWriter $writer;

    private EInvoiceReader $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->invoice = SampleInvoice::create(new DateTimeImmutable('2026-12-15'));
        $this->writer = $this->app->make(EInvoiceWriter::class);
        $this->reader = $this->app->make(EInvoiceReader::class);
    }

    public function test_xrechnung_uses_the_xrechnung_3_0_identifier_and_peppol_billing_process(): void
    {
        $xml = $this->writer->xrechnung($this->invoice);

        $this->assertStringContainsString('urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:xrechnung_3.0', $xml);
        $this->assertStringContainsString('urn:fdc:peppol.eu:2017:poacc:billing:01:1.0', $xml);
    }

    public function test_generated_xml_can_be_read_back_with_the_same_data(): void
    {
        $read = $this->reader->read($this->writer->xrechnung($this->invoice), 'xml');

        $this->assertSame('XRechnung 3.0 (UN/CEFACT CII)', $read->format);
        $this->assertSame('RE-2026-0001', $read->number);
        $this->assertSame('2026-12-15', $read->issueDate?->format('Y-m-d'));
        $this->assertSame('04011000-12345-34', $read->buyerReference);
        $this->assertSame('Musterfirma Nord GmbH', $read->seller['name']);
        $this->assertSame('DE123456789', $read->seller['vatId']);
        $this->assertSame('rechnung@musterfirma-nord.example', $read->seller['email']);
        $this->assertSame('Beispiel Handels AG', $read->buyer['name']);
        $this->assertSame('Nürnberg', $read->buyer['city']);
        $this->assertSame('DE02120300000000202051', $read->payment['iban']);
        $this->assertSame('2026-12-29', $read->payment['dueDate']?->format('Y-m-d'));

        $this->assertSame(
            ['Softwareentwicklung', 'Schnittstelle ERP-Anbindung (Pauschale)', 'Fachbuch „E-Rechnung kompakt“'],
            array_column($read->lines, 'name'),
        );
        $this->assertEquals([8, 1, 1], array_column($read->lines, 'quantity'));
        $this->assertSame(['HUR', 'LS', 'H87'], array_column($read->lines, 'unit'));
        $this->assertEquals([760.0, 1200.0, 29.9], array_column($read->lines, 'netAmount'));

        $this->assertEqualsWithDelta(1989.90, $read->totals['net'], 0.001);
        $this->assertEqualsWithDelta(374.49, $read->totals['tax'], 0.001);
        $this->assertEqualsWithDelta(2364.39, $read->totals['gross'], 0.001);
        $this->assertEqualsWithDelta(2364.39, $read->totals['due'], 0.001);
        $this->assertCount(2, $read->taxes);
    }

    public function test_pdf_contains_the_embedded_xml(): void
    {
        $pdf = $this->writer->zugferdPdf($this->invoice);

        $this->assertStringStartsWith('%PDF-', $pdf);

        $attachment = InvoiceSuitePdfDocumentReader::createFromContent($pdf)->getInvoiceDocumentAttachment();
        $this->assertNotNull($attachment);
        $this->assertSame('xrechnung.xml', $attachment->getAttachmentFilename());
        $this->assertSame($this->writer->xrechnung($this->invoice), $attachment->getAttachmentContent());
    }

    public function test_pdf_can_be_read_back(): void
    {
        $read = $this->reader->read($this->writer->zugferdPdf($this->invoice), 'pdf');

        $this->assertSame('ZUGFeRD-PDF', $read->sourceType);
        $this->assertSame('RE-2026-0001', $read->number);
        $this->assertEqualsWithDelta(2364.39, $read->totals['gross'], 0.001);
    }

    public function test_xml_with_a_dtd_is_rejected_before_parsing(): void
    {
        $xxe = '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x>&e;</x>';

        $this->expectException(UnreadableInvoiceException::class);
        $this->reader->read($xxe, 'xml');
    }

    public function test_pdf_without_embedded_invoice_is_rejected(): void
    {
        $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
        $mpdf->WriteHTML('<p>Keine E-Rechnung</p>');

        $this->expectException(UnreadableInvoiceException::class);
        $this->reader->read($mpdf->Output('', 'S'), 'pdf');
    }
}
