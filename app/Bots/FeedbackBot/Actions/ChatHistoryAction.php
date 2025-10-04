<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Models\ChatHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ChatHistoryAction
{
    private User $user;

    private ChatHistory $actualChat;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function makeChatHistoryRecord($actualGroup): ChatHistory
    {
        $new_record = ChatHistory::create([
            'group_id' => $actualGroup->group->id,
            'user_id' => $this->user->id,
        ]);
        if ($new_record instanceof ChatHistory) {
            return $new_record;
        } else {
            throw new \Exception(__('exception.chat_history_record_is_not_create'));
        }
    }

    public function findMyActualChatHistory(): ChatHistoryAction
    {
        $this->actualChat = ChatHistory::where('user_id', $this->user->id)
            ->latest()
            ->first();
        if ($this->actualChat instanceof ChatHistory) {
            return $this;
        } else {
            throw new \Exception(__('exception.chat_history_record_is_exists_but'));
        }
    }

    public function recordExists(): self
    {
        $exists = ChatHistory::where('user_id', $this->user->id)->exists();
        if ($exists === true) {
            return $this;
        } else {
            throw new \Exception(__('exception.chat_history_record_is_not_exists'));
        }
    }

    public function getMyActualChat(): ChatHistory
    {
        return $this->actualChat;
    }

    public function touchMyActualChat(): void
    {
        if ($this->actualChat instanceof ChatHistory) {
            $this->actualChat->touch();
        } else {
            throw new \Exception(__('exception.chat_history_actual_chat_is_not_exists'));
        }
    }

    public function addClosedAtTime(): void
    {
        $this->actualChat->update(['closed_at' => now()]);
    }

    public function getAllUnclosedChat(): Collection
    {
        return ChatHistory::where('closed_at', null)->get();
    }

    public function getPrettyTotalChats(): string
    {
        $chats = ChatHistory::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('count(*) as total')
        )
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
        if ($chats instanceof Collection) {
            $result = collect($chats)->map(function ($chat) {
                return "Date: {$chat->date}\nTotal: {$chat->total}";
            })->all();

            return implode("\n", $result);
        } else {
            throw new \Exception(__('exceptions.couldnt_build_raw_stat'));
        }
    }
}
