<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Checks the IBAN format and its ISO 13616 check digits (mod 97). Spaces are ignored. */
final class Iban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $iban = strtoupper(str_replace(' ', '', (string) $value));

        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban) || !self::hasValidChecksum($iban)) {
            $fail('validation.iban')->translate();
        }
    }

    public static function hasValidChecksum(string $iban): bool
    {
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $numeric = preg_replace_callback('/[A-Z]/', fn (array $m) => (string) (ord($m[0]) - 55), $rearranged);

        // Piecewise mod 97, so no big-integer extension is needed.
        $remainder = 0;
        foreach (str_split((string) $numeric, 7) as $chunk) {
            $remainder = (int) ($remainder . $chunk) % 97;
        }

        return $remainder === 1;
    }
}
