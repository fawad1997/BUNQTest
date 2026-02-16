<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ForbiddenException;
use App\Exceptions\ValidationException;
use App\Repositories\MembershipRepository;
use App\Repositories\MessageRepository;

final class MessageService
{
    private const MAX_CONTENT_LENGTH = 10_000;
    private const DEFAULT_LIMIT      = 50;
    private const MAX_LIMIT           = 200;

    public function __construct(
        private readonly MessageRepository $messageRepository,
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    /**
     * Send a message to a group.
     *
     * @return array<string, mixed>  The created message.
     */
    public function sendMessage(int $userId, int $groupId, string $content): array
    {
        $this->assertMembership($userId, $groupId);

        $content = trim($content);

        if ($content === '') {
            throw new ValidationException('Message content is required.');
        }

        if (mb_strlen($content) > self::MAX_CONTENT_LENGTH) {
            throw new ValidationException(
                sprintf('Message content must not exceed %d characters.', self::MAX_CONTENT_LENGTH)
            );
        }

        $messageId = $this->messageRepository->create($groupId, $userId, $content);

        return $this->messageRepository->findById($messageId);
    }

    /**
     * List messages in a group with cursor-based pagination for efficient polling.
     *
     * @return list<array<string, mixed>>
     */
    public function listMessages(int $userId, int $groupId, ?int $sinceId = null, ?int $limit = null): array
    {
        $this->assertMembership($userId, $groupId);

        $limit = $this->normaliseLimit($limit);

        return $this->messageRepository->findByGroup($groupId, $sinceId, $limit);
    }

    /**
     * Ensure the user is a member of the group; throw 403 otherwise.
     */
    private function assertMembership(int $userId, int $groupId): void
    {
        if (!$this->membershipRepository->exists($userId, $groupId)) {
            throw new ForbiddenException('You must be a member of this group to perform this action.');
        }
    }

    private function normaliseLimit(?int $limit): int
    {
        if ($limit === null || $limit <= 0) {
            return self::DEFAULT_LIMIT;
        }

        return min($limit, self::MAX_LIMIT);
    }
}
