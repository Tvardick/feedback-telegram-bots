<?php

namespace App\Repositories\Contracts;

use App\Models\ChatHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface ChatHistoryRepositoryInterface
{
    public function createForUser(User $user, array $data): ChatHistory;

    public function getActiveChatCount(User $user): int;

    public function getUserChatHistory(User $user): Collection;

    public function getlastActiveChat(User $user): ChatHistory;

    public function getUnclosedChats(): Collection;

    public function closeChatsByTimeout(int $timeoutMinutes): int;
}
