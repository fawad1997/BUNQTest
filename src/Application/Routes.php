<?php

declare(strict_types=1);

namespace App\Application;

use App\Controllers\GroupController;
use App\Controllers\MessageController;
use App\Controllers\UserController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Register all application routes.
 */
final class Routes
{
    public static function register(App $app): void
    {
        // Welcome route
        $app->get('/', function ($request, $response) {
            $payload = [
                'message' => 'Chat Application API',
                'version' => '1.0.0',
                'endpoints' => [
                    'POST /users' => 'Create a new user',
                    'GET /users/me' => 'Get current user info (requires auth)',
                    'POST /groups' => 'Create a group (requires auth)',
                    'GET /groups' => 'List all groups (requires auth)',
                ]
            ];
            $response->getBody()->write(json_encode($payload));
            return $response->withHeader('Content-Type', 'application/json');
        });

        // CORS preflight
        $app->options('/{routes:.+}', function ($request, $response) {
            return $response;
        });

        // Public route — no authentication required
        $app->post('/users', [UserController::class, 'create']);

        // Authenticated routes
        $app->group('', function (RouteCollectorProxy $group) {
            // User
            $group->get('/users/me', [UserController::class, 'me']);

            // Groups
            $group->post('/groups', [GroupController::class, 'create']);
            $group->get('/groups', [GroupController::class, 'list']);
            $group->get('/groups/{id}', [GroupController::class, 'show']);
            $group->post('/groups/{id}/join', [GroupController::class, 'join']);
            $group->delete('/groups/{id}/leave', [GroupController::class, 'leave']);

            // Messages
            $group->post('/groups/{id}/messages', [MessageController::class, 'create']);
            $group->get('/groups/{id}/messages', [MessageController::class, 'list']);
        })->add(AuthMiddleware::class);
    }
}
