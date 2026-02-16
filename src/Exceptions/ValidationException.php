<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when input validation fails (HTTP 400).
 */
final class ValidationException extends RuntimeException
{
}
