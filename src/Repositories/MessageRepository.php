<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class MessageRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Create a new message and return its ID.
     */
    public function create(int $groupId, int $userId, string $content): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (group_id, user_id, content) VALUES (:group_id, :user_id, :content)'
        );
        $stmt->execute([
            'group_id' => $groupId,
            'user_id'  => $userId,
            'content'  => $content,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find a single message by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.username
             FROM messages m
             JOIN users u ON u.id = m.user_id
             WHERE m.id = :id'
        );
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retrieve messages for a group with cursor-based pagination.
     *
     * Returns messages with id > $sinceId, ordered ascending, limited to $limit rows.
     * This is optimised for polling: clients pass the last seen message ID.
     *
     * @return list<array<string, mixed>>
     */
    public function findByGroup(int $groupId, ?int $sinceId = null, int $limit = 50): array
    {
        $sinceId = $sinceId ?? 0;

        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.username
             FROM messages m
             JOIN users u ON u.id = m.user_id
             WHERE m.group_id = :group_id AND m.id > :since_id
             ORDER BY m.id ASC
             LIMIT :limit'
        );
        $stmt->bindValue('group_id', $groupId, PDO::PARAM_INT);
        $stmt->bindValue('since_id', $sinceId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
