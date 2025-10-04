<?php

namespace App\Repositories;

use App\Enums\ChatHistoryState;
use App\Models\ChatHistory;
use App\Models\User;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ChatHistoryRepository implements ChatHistoryRepositoryInterface
{
    public function createForUser(User $user, array $data): ChatHistory
    {
        return ChatHistory::create(array_merge($data, ['user_id' => $user->id]));
    }

    public function getActiveChatCount(User $user): int
    {
        return ChatHistory::where('user_id', $user->id)
            ->where('state', ChatHistoryState::ACTIVE)
            ->count();
    }

    public function getUserChatHistory(User $user): Collection
    {
        return ChatHistory::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getUnclosedChats(): Collection
    {
        return ChatHistory::whereIn('state', ChatHistoryState::activeStates())
            ->get();
    }

    public function getlastActiveChat(User $user): ChatHistory
    {
        return ChatHistory::where('user_id', $user->id)
            ->whereIn('state', ChatHistoryState::activeStates())
            ->latest()
            ->first();
    }

    public function closeChatsByTimeout(int $timeoutMinutes): int
    {
        $threshold = now()->subMinutes($timeoutMinutes);

        return ChatHistory::where('state', ChatHistoryState::ACTIVE)
            ->where('updated_at', '<', $threshold)
            ->update([
                'state' => ChatHistoryState::CLOSED,
                'closed_at' => now(),
            ]);
    }
}
