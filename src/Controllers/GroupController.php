<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ValidationException;
use App\Services\GroupService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class GroupController
{
    public function __construct(private readonly GroupService $groupService)
    {
    }

    /**
     * POST /groups — Create a new group.
     */
    public function create(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('user');
        $body = (array) $request->getParsedBody();
        $name = (string) ($body['name'] ?? '');

        $group = $this->groupService->createGroup((int) $user['id'], $name);

        return self::json($response, ['data' => $group], 201);
    }

    /**
     * GET /groups — List all groups (with membership flag for current user).
     */
    public function list(Request $request, Response $response): Response
    {
        $user   = $request->getAttribute('user');
        $groups = $this->groupService->listGroups((int) $user['id']);

        return self::json($response, ['data' => $groups]);
    }

    /**
     * GET /groups/{id} — Get a single group.
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        $groupId = self::parseId($args['id'] ?? '');
        $group   = $this->groupService->getGroup($groupId);

        return self::json($response, ['data' => $group]);
    }

    /**
     * POST /groups/{id}/join — Join a group.
     */
    public function join(Request $request, Response $response, array $args): Response
    {
        $user    = $request->getAttribute('user');
        $groupId = self::parseId($args['id'] ?? '');

        $this->groupService->joinGroup((int) $user['id'], $groupId);

        return self::json($response, ['message' => 'Joined the group successfully.']);
    }

    /**
     * DELETE /groups/{id}/leave — Leave a group.
     */
    public function leave(Request $request, Response $response, array $args): Response
    {
        $user    = $request->getAttribute('user');
        $groupId = self::parseId($args['id'] ?? '');

        $this->groupService->leaveGroup((int) $user['id'], $groupId);

        return self::json($response, ['message' => 'Left the group successfully.']);
    }

    /**
     * Parse and validate a route parameter as a positive integer ID.
     */
    private static function parseId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new ValidationException('Invalid ID parameter.');
        }

        return (int) $value;
    }

    /**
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
