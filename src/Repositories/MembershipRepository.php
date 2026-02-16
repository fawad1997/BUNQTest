<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class MembershipRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Add a user to a group.
     */
    public function create(int $userId, int $groupId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO memberships (user_id, group_id) VALUES (:user_id, :group_id)'
        );
        $stmt->execute(['user_id' => $userId, 'group_id' => $groupId]);
    }

    /**
     * Check whether a user is a member of a group.
     */
    public function exists(int $userId, int $groupId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM memberships WHERE user_id = :user_id AND group_id = :group_id'
        );
        $stmt->execute(['user_id' => $userId, 'group_id' => $groupId]);

        return (bool) $stmt->fetch();
    }

    /**
     * Remove a user from a group.
     */
    public function delete(int $userId, int $groupId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM memberships WHERE user_id = :user_id AND group_id = :group_id'
        );
        $stmt->execute(['user_id' => $userId, 'group_id' => $groupId]);

        return $stmt->rowCount() > 0;
    }
}
