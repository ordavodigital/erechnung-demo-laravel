<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\InvoiceValidator;
use App\Exceptions\UnreadableInvoiceException;
use App\Http\Requests\CheckInvoiceRequest;
use App\Services\EInvoiceReader;
use Illuminate\Http\Response;

/**
 * Function 2: check an incoming e-invoice. The uploaded file is only read in memory;
 * it is never moved or stored (PHP removes the temporary upload after the request).
 */
class CheckInvoiceController extends Controller
{
    /** Sample files offered on the page ("Beispiel laden"). */
    public const SAMPLES = [
        'gueltig' => ['file' => 'samples/xrechnung-gueltig.xml', 'label' => 'Gültige XRechnung (XML)'],
        'fehlerhaft' => ['file' => 'samples/xrechnung-fehlerhaft.xml', 'label' => 'Fehlerhafte XRechnung (XML)'],
        'zugferd' => ['file' => 'samples/zugferd-gueltig.pdf', 'label' => 'Gültige ZUGFeRD-Rechnung (PDF)'],
    ];

    public function __construct(
        private readonly EInvoiceReader $reader,
        private readonly InvoiceValidator $validator,
    ) {}

    public function show(): Response
    {
        return response()->view('check', ['samples' => self::SAMPLES]);
    }

    public function upload(CheckInvoiceRequest $request): Response
    {
        $file = $request->file('invoice');

        return $this->check((string) $file->get(), strtolower($file->getClientOriginalExtension()), $file->getClientOriginalName());
    }

    public function sample(string $sample): Response
    {
        abort_unless(isset(self::SAMPLES[$sample]), 404);
        $path = base_path(self::SAMPLES[$sample]['file']);

        return $this->check((string) file_get_contents($path), pathinfo($path, PATHINFO_EXTENSION), basename($path));
    }

    private function check(string $content, string $extension, string $fileName): Response
    {
        try {
            $invoice = $this->reader->read($content, $extension);
        } catch (UnreadableInvoiceException $e) {
            return response()->view('check', [
                'samples' => self::SAMPLES,
                'fileName' => $fileName,
                'readError' => $e->getMessage(),
            ], 422);
        }

        return response()->view('check', [
            'samples' => self::SAMPLES,
            'fileName' => $fileName,
            'invoice' => $invoice,
            'result' => $this->validator->validate($invoice->xml),
        ]);
    }
}
