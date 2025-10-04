<?php

namespace App\Repositories;

use App\Enums\GroupStatus;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\GroupStateRepositoryInterface;

class GroupStateRepository implements GroupStateRepositoryInterface
{
    public function findByUser(User $user): ?GroupState
    {
        return GroupState::where('user_id', $user->id)->first();
    }

    public function createForUser(User $user, array $data): GroupState
    {
        return GroupState::create(array_merge($data, ['user_id' => $user->id]));
    }

    public function findFreeGroup(): ?GroupState
    {
        return GroupState::where('state', GroupStatus::FREE)->first();
    }

    public function setGroupBusy(GroupState $groupState, User $user): GroupState
    {
        $groupState->update([
            'state' => GroupStatus::BUSY,
            'user_id' => $user->id,
        ]);

        return $groupState->fresh();
    }

    public function setGroupFree(GroupState $groupState): GroupState
    {
        $groupState->update([
            'state' => GroupStatus::FREE,
            'user_id' => null,
        ]);

        return $groupState->fresh();
    }

    public function getActiveByGroupId(int $groupId): ?GroupState
    {
        return GroupState::where('group_id', $groupId)
            ->where('state', GroupStatus::BUSY)
            ->whereNotNull('user_id')
            ->with('user')
            ->first();
    }

    public function findActiveGroupByUserId(string $userId): ?GroupState
    {
        return GroupState::where('user_id', $userId)
            ->where('state', GroupStatus::BUSY)
            ->with('group')
            ->first();
    }
}
