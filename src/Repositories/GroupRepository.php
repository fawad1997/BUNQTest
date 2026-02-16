<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class GroupRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Create a new group and return its ID.
     */
    public function create(string $name, int $createdBy): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO groups (name, created_by) VALUES (:name, :created_by)'
        );
        $stmt->execute(['name' => $name, 'created_by' => $createdBy]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find a group by its ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM groups WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Return all groups.
     *
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM groups ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    /**
     * Return all groups with an `is_member` flag for the given user.
     *
     * @return list<array<string, mixed>>
     */
    public function findAllWithMembership(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT g.*,
                    CASE WHEN m.id IS NOT NULL THEN 1 ELSE 0 END AS is_member
             FROM groups g
             LEFT JOIN memberships m ON m.group_id = g.id AND m.user_id = :user_id
             ORDER BY g.id ASC'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map(function (array $row): array {
            $row['is_member'] = (bool) $row['is_member'];
            return $row;
        }, $stmt->fetchAll());
    }
}
