<?php

namespace App\Bots\FeedbackBot\Services;

use App\Enums\ChatHistoryState;
use App\Models\ChatHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ChatStatisticsService
{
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

    public function getTotalChatsCount(): int
    {
        return ChatHistory::count();
    }

    public function getActiveChatsCount(): int
    {
        return ChatHistory::whereIn('state', ChatHistoryState::activeStates())->count();
    }

    public function getClosedChatsCount(): int
    {
        return ChatHistory::where('state', ChatHistoryState::CLOSED)->count();
    }

    public function getChatsByDateRange(\Carbon\Carbon $from, \Carbon\Carbon $to): Collection
    {
        return ChatHistory::whereBetween('created_at', [$from, $to])->get();
    }
}