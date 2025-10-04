<?php

namespace App\Services;

use App\Enums\GroupStatus;
use App\Exceptions\UserLevelException;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\GroupStateRepositoryInterface;

class GroupManagementService
{
    public function __construct(
        private readonly GroupStateRepositoryInterface $groupStateRepository,
    ) {}

    public function assignUserToFreeGroup(User $user): GroupState
    {
        $this->validateUserNotBusy($user);
        $freeGroup = $this->findFreeGroup();

        return $this->groupStateRepository->setGroupBusy($freeGroup, $user);
    }

    public function releaseUserFromGroup(User $user): GroupState
    {
        $userGroup = $this->findUserActiveGroup($user);

        return $this->groupStateRepository->setGroupFree($userGroup);
    }

    public function findFreeGroup(): GroupState
    {
        $freeGroup = $this->groupStateRepository->findFreeGroup();

        if (! $freeGroup instanceof GroupState) {
            throw new UserLevelException(__('exceptions.free_chat'));
        }

        return $freeGroup;
    }

    public function findUserActiveGroup(User $user): GroupState
    {
        $existingGroup = $this->groupStateRepository->findByUser($user);

        if (! $existingGroup || $existingGroup->state !== GroupStatus::BUSY) {
            throw new UserLevelException(__('exceptions.group_not_found'));
        }

        return $existingGroup;
    }

    private function validateUserNotBusy(User $user): void
    {
        $existingGroup = $this->groupStateRepository->findActiveGroupByUserId($user->id);

        if ($existingGroup) {
            throw new UserLevelException(__('exceptions.found_another_group'));
        }
    }
}
