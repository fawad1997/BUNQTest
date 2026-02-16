<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class UserController
{
    public function __construct(private readonly UserService $userService)
    {
    }

    /**
     * POST /users — Create a new user.
     */
    public function create(Request $request, Response $response): Response
    {
        $body     = (array) $request->getParsedBody();
        $username = (string) ($body['username'] ?? '');

        $user = $this->userService->createUser($username);

        return self::json($response, [
            'data' => $user,
        ], 201);
    }

    /**
     * GET /users/me — Get the authenticated user's info.
     */
    public function me(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('user');

        // Strip the token from the response for safety
        unset($user['token']);

        return self::json($response, [
            'data' => $user,
        ]);
    }

    /**
     * Write a JSON response.
     *
     * @param array<string, mixed> $data
     */
    private static function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }
}
