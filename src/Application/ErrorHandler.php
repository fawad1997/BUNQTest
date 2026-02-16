<?php

declare(strict_types=1);

namespace App\Application;

use App\Exceptions\ConflictException;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Throwable;

/**
 * Custom JSON error handler.
 *
 * Maps application exceptions to proper HTTP status codes
 * and always returns a JSON error body.
 */
final class ErrorHandler
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails,
    ): ResponseInterface {
        $statusCode = $this->resolveStatusCode($exception);
        $message    = $this->resolveMessage($exception, $displayErrorDetails, $statusCode);

        $payload = [
            'error' => [
                'status'  => $statusCode,
                'message' => $message,
            ],
        ];

        $response = $this->app->getResponseFactory()->createResponse($statusCode);
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json');
    }

    private function resolveStatusCode(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof ValidationException   => 400,
            $exception instanceof UnauthorizedException => 401,
            $exception instanceof ForbiddenException     => 403,
            $exception instanceof NotFoundException      => 404,
            $exception instanceof ConflictException      => 409,
            default                                      => 500,
        };
    }

    private function resolveMessage(Throwable $exception, bool $displayErrorDetails, int $statusCode): string
    {
        // Always show messages for known application exceptions
        if ($statusCode < 500) {
            return $exception->getMessage();
        }

        // For 500s, only reveal details in debug mode
        return $displayErrorDetails
            ? $exception->getMessage()
            : 'Internal server error.';
    }
}
