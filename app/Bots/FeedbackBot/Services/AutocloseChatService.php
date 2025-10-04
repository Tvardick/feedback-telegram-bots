<?php

namespace App\Bots\FeedbackBot\Services;

use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Enums\ChatHistoryState;
use App\Models\ChatHistory;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class AutocloseChatService
{
    private const TIMEOUT_MINUTES = 60;

    public function __construct(
        private readonly ChatHistoryRepositoryInterface $chatHistoryRepository,
        private readonly GroupsAction $groupsAction,
    ) {}

    /**
     * Process all active chats and close those that have timed out.
     *
     * @return int Number of chats that were auto-closed
     */
    public function processTimeoutChats(): int
    {
        $timedOutChats = $this->getTimedOutChats();

        if ($timedOutChats->isEmpty()) {
            return 0;
        }
        Log::info('Auto-closed timed out chats start', ['open_chats' => $timedOutChats->count()]);

        $closedCount = 0;
        foreach ($timedOutChats as $chat) {
            try {
                $this->autoCloseChat($chat);
                $closedCount++;
            } catch (\Exception $e) {
                Log::error('Failed to auto-close chat', [
                    'chat_id' => $chat->id,
                    'user_id' => $chat->user_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Auto-closed timed out chats finish: ', ['closed_count' => $closedCount]);

        return $closedCount;
    }

    /**
     * Get all active chats that have timed out.
     *
     * @return Collection<ChatHistory>Collection
     */
    private function getTimedOutChats(): Collection
    {
        $thresholdTime = now()->subMinutes(self::TIMEOUT_MINUTES);

        return ChatHistory::with(['user', 'group.state'])
            ->whereIn('state', ChatHistoryState::activeStates())
            ->where('updated_at', '<', $thresholdTime)
            ->get();
    }

    /**
     * Auto-close a specific chat and update related entities.
     */
    private function autoCloseChat(ChatHistory $chat): void
    {
        if ($chat->group && $chat->group->state) {
            $this->groupsAction->setAutoCloseChatting($chat->group->state);
        }
    }

    /**
     * Get timeout threshold in minutes.
     */
    public function getTimeoutMinutes(): int
    {
        return self::TIMEOUT_MINUTES;
    }
}
