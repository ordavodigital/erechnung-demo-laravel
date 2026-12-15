<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Invoice;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Renders the human-readable invoice page (A4) from a Blade view with mPDF.
 * The XML is embedded afterwards by {@see EInvoiceWriter}.
 */
final class InvoicePdfRenderer
{
    public function __construct(
        private readonly ViewFactory $views,
    ) {}

    public function render(Invoice $invoice): string
    {
        $tempDir = storage_path('framework/cache/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'format' => 'A4',
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 18,
            'margin_bottom' => 28,
            'margin_footer' => 10,
            'default_font' => 'dejavusans',
            'tempDir' => $tempDir,
        ]);
        $mpdf->SetTitle("Rechnung {$invoice->number}");
        $mpdf->SetAuthor($invoice->seller->name);
        $mpdf->SetCreator('Ordavo E-Rechnung Demo');

        $html = $this->views->make('pdf.invoice', ['invoice' => $invoice])->render();
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
