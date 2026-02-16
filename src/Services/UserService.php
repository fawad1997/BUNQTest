<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Repositories\UserRepository;
use Ramsey\Uuid\Uuid;

final class UserService
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    /**
     * Register a new user with the given username.
     *
     * @return array{id: int, username: string, token: string, created_at: string}
     */
    public function createUser(string $username): array
    {
        $username = trim($username);

        if ($username === '') {
            throw new ValidationException('Username is required.');
        }

        if (mb_strlen($username) > 100) {
            throw new ValidationException('Username must not exceed 100 characters.');
        }

        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
            throw new ValidationException('Username may only contain letters, numbers, hyphens, and underscores.');
        }

        if ($this->userRepository->usernameExists($username)) {
            throw new ConflictException('Username is already taken.');
        }

        $token = Uuid::uuid4()->toString();
        $id    = $this->userRepository->create($username, $token);
        $user  = $this->userRepository->findById($id);

        return $user;
    }
}
