<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** The uploaded file is not a readable e-invoice. The message is shown to the user (German). */
final class UnreadableInvoiceException extends RuntimeException {}
