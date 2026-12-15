<?php

declare(strict_types=1);

namespace App\Validation;

enum ValidationStatus: string
{
    case Acceptable = 'acceptable';
    case Rejected = 'rejected';
    case Unavailable = 'unavailable';
}
