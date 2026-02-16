<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a requested resource is not found (HTTP 404).
 */
final class NotFoundException extends RuntimeException
{
}
