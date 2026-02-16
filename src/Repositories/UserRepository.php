<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Create a new user and return their ID.
     */
    public function create(string $username, string $token): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, token) VALUES (:username, :token)'
        );
        $stmt->execute(['username' => $username, 'token' => $token]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Find a user by their bearer token.
     *
     * @return array<string, mixed>|null
     */
    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE token = :token');
        $stmt->execute(['token' => $token]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find a user by their ID.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Check whether a username is already taken.
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);

        return (bool) $stmt->fetch();
    }
}
