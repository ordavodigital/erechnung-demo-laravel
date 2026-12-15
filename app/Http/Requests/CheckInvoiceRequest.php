<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the upload on the "Prüfen" page: only XML or PDF, at most 5 MB. */
class CheckInvoiceRequest extends FormRequest
{
    public const MAX_KILOBYTES = 5120;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'invoice' => [
                'required',
                'file',
                'max:' . self::MAX_KILOBYTES,
                'extensions:xml,pdf',
                'mimetypes:application/pdf,application/xml,text/xml,text/plain',
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['invoice' => 'Datei'];
    }
}
