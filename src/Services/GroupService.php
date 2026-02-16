<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Repositories\GroupRepository;
use App\Repositories\MembershipRepository;

final class GroupService
{
    public function __construct(
        private readonly GroupRepository $groupRepository,
        private readonly MembershipRepository $membershipRepository,
    ) {
    }

    /**
     * Create a new group. The creator is automatically added as a member.
     *
     * @return array<string, mixed>
     */
    public function createGroup(int $userId, string $name): array
    {
        $name = trim($name);

        if ($name === '') {
            throw new ValidationException('Group name is required.');
        }

        if (mb_strlen($name) > 255) {
            throw new ValidationException('Group name must not exceed 255 characters.');
        }

        $groupId = $this->groupRepository->create($name, $userId);

        // Auto-join the creator
        $this->membershipRepository->create($userId, $groupId);

        return $this->groupRepository->findById($groupId);
    }

    /**
     * List all groups, optionally enriched with membership info.
     *
     * @return list<array<string, mixed>>
     */
    public function listGroups(?int $userId = null): array
    {
        if ($userId !== null) {
            return $this->groupRepository->findAllWithMembership($userId);
        }

        return $this->groupRepository->findAll();
    }

    /**
     * Get a single group by ID.
     *
     * @return array<string, mixed>
     */
    public function getGroup(int $groupId): array
    {
        $group = $this->groupRepository->findById($groupId);

        if ($group === null) {
            throw new NotFoundException('Group not found.');
        }

        return $group;
    }

    /**
     * Join a group. Returns silently if already a member (idempotent-ish) — or throws ConflictException.
     */
    public function joinGroup(int $userId, int $groupId): void
    {
        $group = $this->groupRepository->findById($groupId);

        if ($group === null) {
            throw new NotFoundException('Group not found.');
        }

        if ($this->membershipRepository->exists($userId, $groupId)) {
            throw new ConflictException('You are already a member of this group.');
        }

        $this->membershipRepository->create($userId, $groupId);
    }

    /**
     * Leave a group.
     */
    public function leaveGroup(int $userId, int $groupId): void
    {
        $group = $this->groupRepository->findById($groupId);

        if ($group === null) {
            throw new NotFoundException('Group not found.');
        }

        $removed = $this->membershipRepository->delete($userId, $groupId);

        if (!$removed) {
            throw new NotFoundException('You are not a member of this group.');
        }
    }
}
