<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when authentication is missing or invalid (HTTP 401).
 */
final class UnauthorizedException extends RuntimeException
{
}
