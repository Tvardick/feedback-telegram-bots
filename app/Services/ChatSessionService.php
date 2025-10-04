<?php

namespace App\Services;

use App\Enums\ChatHistoryState;
use App\Enums\UserStatus;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;

class ChatSessionService
{
    public function __construct(
        private readonly ChatHistoryRepositoryInterface $chatHistoryRepository,
    ) {}

    public function startChatSession(User $user, GroupState $groupState): void
    {
        $this->updateUserState($user, UserStatus::CHATTING);
        $this->createChatHistory($user, $groupState);
    }

    public function stopChatSession(User $user): void
    {
        $this->closeChatHistory($user);
        $this->updateUserState($user, UserStatus::ACTIVE);
    }

    public function autoCloseChatSession(User $user): void
    {
        $this->closeChatHistory($user);
        $this->updateUserState($user, UserStatus::ACTIVE);
    }

    private function createChatHistory(User $user, GroupState $groupState): void
    {
        $this->chatHistoryRepository->createForUser($user, [
            'group_id' => $groupState->group->id,
            'state' => ChatHistoryState::ACTIVE,
        ]);
    }

    private function closeChatHistory(User $user): void
    {
        $activeChat = $this->chatHistoryRepository->getlastActiveChat($user);
        $activeChat->update([
            'state' => ChatHistoryState::CLOSED,
            'closed_at' => now(),
        ]);
    }

    private function updateUserState(User $user, UserStatus $status): void
    {
        $user->update(['status' => $status]);
    }
}