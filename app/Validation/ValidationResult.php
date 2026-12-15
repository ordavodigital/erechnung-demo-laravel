<?php

declare(strict_types=1);

namespace App\Validation;

/** Outcome of a validation run. */
final readonly class ValidationResult
{
    /**
     * @param  list<ValidationMessage>  $messages
     */
    private function __construct(
        public ValidationStatus $status,
        public array $messages = [],
        public ?string $scenario = null,
        public ?string $unavailableReason = null,
    ) {}

    /** @param  list<ValidationMessage>  $messages */
    public static function acceptable(array $messages, ?string $scenario): self
    {
        return new self(ValidationStatus::Acceptable, $messages, $scenario);
    }

    /** @param  list<ValidationMessage>  $messages */
    public static function rejected(array $messages, ?string $scenario): self
    {
        return new self(ValidationStatus::Rejected, $messages, $scenario);
    }

    /** The validator could not run (e.g. Java or the KoSIT files are missing). */
    public static function unavailable(string $reason): self
    {
        return new self(ValidationStatus::Unavailable, unavailableReason: $reason);
    }

    public function isAcceptable(): bool
    {
        return $this->status === ValidationStatus::Acceptable;
    }

    /** @return list<ValidationMessage> */
    public function errors(): array
    {
        return array_values(array_filter($this->messages, fn (ValidationMessage $m) => $m->level === 'error'));
    }

    /** @return list<ValidationMessage> */
    public function warnings(): array
    {
        return array_values(array_filter($this->messages, fn (ValidationMessage $m) => $m->level === 'warning'));
    }
}
