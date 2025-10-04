<?php

namespace App\Repositories\Contracts;

use App\Models\GroupState;
use App\Models\User;

interface GroupStateRepositoryInterface
{
    public function findByUser(User $user): ?GroupState;

    public function createForUser(User $user, array $data): GroupState;

    public function findFreeGroup(): ?GroupState;

    public function setGroupBusy(GroupState $groupState, User $user): GroupState;

    public function setGroupFree(GroupState $groupState): GroupState;

    public function getActiveByGroupId(int $groupId): ?GroupState;

    public function findActiveGroupByUserId(string $user_id): ?GroupState;
}
