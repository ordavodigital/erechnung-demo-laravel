<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\Invoice;
use App\Http\Requests\InvoiceRequest;
use App\Services\EInvoiceWriter;
use App\Services\InvoiceFormMapper;
use App\Services\SampleInvoice;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Function 1: create an invoice and download it as XRechnung or ZUGFeRD. */
class CreateInvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceFormMapper $mapper,
        private readonly EInvoiceWriter $writer,
    ) {}

    /** Shows the form, pre-filled with the sample invoice (or the last input after a validation error). */
    public function show(Request $request): View
    {
        $sample = SampleInvoice::create(new DateTimeImmutable('today'));
        $hasOldInput = $request->old('number') !== null;

        return view('create', [
            'form' => $hasOldInput ? $request->old() : $this->mapper->toForm($sample),
            'invoice' => $hasOldInput ? null : $sample,
        ]);
    }

    /** Recalculates the totals for the submitted form. */
    public function calculate(InvoiceRequest $request): View
    {
        return view('create', [
            'form' => $request->validated(),
            'invoice' => $request->toInvoice(),
        ]);
    }

    public function downloadXRechnung(InvoiceRequest $request): Response
    {
        $invoice = $request->toInvoice();

        return $this->download($this->writer->xrechnung($invoice), $invoice, 'xrechnung.xml', 'application/xml');
    }

    public function downloadZugferd(InvoiceRequest $request): Response
    {
        $invoice = $request->toInvoice();

        return $this->download($this->writer->zugferdPdf($invoice), $invoice, 'zugferd.pdf', 'application/pdf');
    }

    private function download(string $content, Invoice $invoice, string $suffix, string $mimeType): Response
    {
        $fileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $invoice->number) . '_' . $suffix;

        return response($content, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
