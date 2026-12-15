<?php

declare(strict_types=1);

namespace App\Validation;

/** A single finding of the validator, e.g. rule BR-DE-15 with its description. */
final readonly class ValidationMessage
{
    public function __construct(
        public string $level,
        public string $code,
        public string $text,
        public ?string $location = null,
    ) {}
}
