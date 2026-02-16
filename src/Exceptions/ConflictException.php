<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an action conflicts with existing state (HTTP 409).
 */
final class ConflictException extends RuntimeException
{
}
