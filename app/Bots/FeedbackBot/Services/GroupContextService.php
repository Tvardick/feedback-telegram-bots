<?php

namespace App\Bots\FeedbackBot\Services;

use App\Exceptions\AppLevelException;
use App\Exceptions\UserLevelException;
use App\Models\Group;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\GroupStateRepositoryInterface;

class GroupContextService
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly GroupStateRepositoryInterface $groupStateRepository,
    ) {}

    public function findGroupByTelegramChatId(int $groupChatId, int $userChatId): Group
    {
        if ($groupChatId === $userChatId) {
            throw new UserLevelException(__('exceptions.do_not_write_to_yourself'));
        }

        $group = $this->groupRepository->findByTelegramChatId($groupChatId);

        if (! $group) {
            throw new AppLevelException(__('exceptions.group_not_found'));
        }

        return $group;
    }

    public function findUserActiveGroup(User $user): GroupState
    {
        $group = $this->groupStateRepository->findActiveGroupByUserId($user->id);

        if (! $group) {
            throw new AppLevelException(__('exceptions.active_group_not_found'));
        }

        return $group;
    }

    public function getActiveGroupState(Group $group): GroupState
    {
        $groupState = $this->groupStateRepository->getActiveByGroupId($group->id);

        if (! $groupState) {
            throw new AppLevelException(__('exceptions.group_state_not_found'));
        }

        if (! $groupState->user) {
            throw new AppLevelException(__('exceptions.no_active_customer'));
        }

        return $groupState;
    }

    public function getCustomerFromGroupState(GroupState $groupState): User
    {
        return $groupState->user;
    }

    public function validateSupportCanRespond(User $supportUser, Group $group): void
    {
        if (! $supportUser->role->isSupport()) {
            throw new UserLevelException(__('exceptions.only_support_can_respond'));
        }
    }
}
