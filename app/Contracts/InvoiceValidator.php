<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Validation\ValidationResult;

/** Validates an e-invoice XML against the official rules (EN 16931 / XRechnung). */
interface InvoiceValidator
{
    public function validate(string $xml): ValidationResult;
}
