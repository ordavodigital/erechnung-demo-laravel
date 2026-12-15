<?php

declare(strict_types=1);

namespace App\Data;

/** Seller or buyer. The e-mail is used as electronic address (BT-34 / BT-49), mandatory in XRechnung. */
final readonly class Party
{
    public function __construct(
        public string $name,
        public string $street,
        public string $postcode,
        public string $city,
        public string $email,
        public string $countryCode = 'DE',
        public ?string $vatId = null,
        public ?string $contactName = null,
        public ?string $phone = null,
    ) {}
}
