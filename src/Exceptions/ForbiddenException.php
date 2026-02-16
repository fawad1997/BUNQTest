<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when the user is not allowed to perform an action (HTTP 403).
 */
final class ForbiddenException extends RuntimeException
{
}
