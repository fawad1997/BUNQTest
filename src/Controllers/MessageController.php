<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ValidationException;
use App\Services\MessageService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class MessageController
{
    public function __construct(private readonly MessageService $messageService)
    {
    }

    /**
     * POST /groups/{id}/messages — Send a message to a group.
     */
    public function create(Request $request, Response $response, array $args): Response
    {
        $user    = $request->getAttribute('user');
        $groupId = self::parseId($args['id'] ?? '');
        $body    = (array) $request->getParsedBody();
        $content = (string) ($body['content'] ?? '');

        $message = $this->messageService->sendMessage((int) $user['id'], $groupId, $content);

        return self::json($response, ['data' => $message], 201);
    }

    /**
     * GET /groups/{id}/messages — List messages in a group.
     *
     * Supports polling via query parameters:
     *   ?since_id=123  — return only messages with id > 123
     *   ?limit=50      — max messages to return (default 50, max 200)
     */
    public function list(Request $request, Response $response, array $args): Response
    {
        $user    = $request->getAttribute('user');
        $groupId = self::parseId($args['id'] ?? '');
        $params  = $request->getQueryParams();

        $sinceId = isset($params['since_id']) ? self::parseOptionalInt($params['since_id'], 'since_id') : null;
        $limit   = isset($params['limit']) ? self::parseOptionalInt($params['limit'], 'limit') : null;

        $messages = $this->messageService->listMessages((int) $user['id'], $groupId, $sinceId, $limit);

        return self::json($response, ['data' => $messages]);
    }

    private static function parseId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new ValidationException('Invalid ID parameter.');
        }

        return (int) $value;
    }

    private static function parseOptionalInt(string $value, string $name): int
    {
        if (!ctype_digit($value)) {
            throw new ValidationException("The '{$name}' parameter must be a positive integer.");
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
