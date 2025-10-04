<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Models\GroupState;
use App\Models\User;
use App\Services\ChatNotificationService;
use App\Services\ChatSessionService;
use App\Services\GroupManagementService;

class GroupsAction
{
    public function __construct(
        private readonly ChatSessionService $chatSessionService,
        private readonly GroupManagementService $groupManagementService,
        private readonly ChatNotificationService $chatNotificationService,
    ) {}

    public function setStartChatting(User $user): void
    {
        $assignedGroup = $this->groupManagementService->assignUserToFreeGroup($user);
        $this->chatSessionService->startChatSession($user, $assignedGroup);
        $this->chatNotificationService->notifyGroupAboutNewChat($assignedGroup, $user);
        $this->chatNotificationService->notifyAboutChatStart($assignedGroup, $user);
    }


    public function setStopChatting(User $user): void
    {
        $userGroup = $this->groupManagementService->findUserActiveGroup($user);
        $this->chatNotificationService->notifyAboutChatEnd($userGroup);
        $this->chatSessionService->stopChatSession($user);
        $this->groupManagementService->releaseUserFromGroup($user);
    }

    public function setAutoCloseChatting(GroupState $group_state): void
    {
        $this->chatSessionService->autoCloseChatSession($group_state->user);
        $this->groupManagementService->releaseUserFromGroup($group_state->user);
        $this->chatNotificationService->notifyAboutAutoClose($group_state);
    }

}
