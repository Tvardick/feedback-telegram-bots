<?php

namespace App\Bots\FeedbackBot\Services;

use App\Exceptions\UserLevelException;
use App\Models\GroupState;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use App\Services\GroupManagementService;

class CustomerChatSessionService
{
    public function __construct(
        private readonly GroupManagementService $groupManagementService,
        private readonly ChatHistoryRepositoryInterface $chatHistoryRepository,
    ) {}

    public function findActiveSession(User $customer): GroupState
    {
        try {
            return $this->groupManagementService->findUserActiveGroup($customer);
        } catch (UserLevelException $e) {
            throw new UserLevelException(__('exceptions.no_active_chat_session'));
        }
    }

    public function updateSessionActivity(User $customer): void
    {
        $activeChat = $this->chatHistoryRepository->getlastActiveChat($customer);
        
        if (!$activeChat) {
            throw new UserLevelException(__('exceptions.chat_history_not_found'));
        }

        $activeChat->touch();
    }

    public function validateSessionExists(User $customer): bool
    {
        try {
            $this->findActiveSession($customer);
            return true;
        } catch (UserLevelException) {
            return false;
        }
    }

    public function hasActiveSession(User $customer): bool
    {
        try {
            $this->findActiveSession($customer);
            return true;
        } catch (UserLevelException) {
            return false;
        }
    }
}