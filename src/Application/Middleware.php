<?php

declare(strict_types=1);

namespace App\Application;

use App\Middleware\CorsMiddleware;
use App\Middleware\JsonResponseMiddleware;
use Slim\App;

/**
 * Register application-level middleware.
 */
final class Middleware
{
    public static function register(App $app): void
    {
        // Parse JSON request bodies
        $app->addBodyParsingMiddleware();

        // Ensure all responses have JSON content-type
        $app->add(JsonResponseMiddleware::class);

        // CORS headers for cross-origin frontend requests
        $app->add(CorsMiddleware::class);

        // Routing middleware — must be added before error middleware
        $app->addRoutingMiddleware();

        // Error handling — last middleware added, first to execute
        $settings      = $app->getContainer()->get(Settings::class);
        $displayErrors = $settings->get('app')['displayErrorDetails'] ?? false;

        $errorMiddleware = $app->addErrorMiddleware($displayErrors, true, true);
        $errorMiddleware->setDefaultErrorHandler(new ErrorHandler($app));
    }
}
