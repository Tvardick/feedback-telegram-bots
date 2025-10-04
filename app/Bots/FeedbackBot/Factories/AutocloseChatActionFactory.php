<?php

namespace App\Bots\FeedbackBot\Factories;

use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Bots\FeedbackBot\Services\AutocloseChatService;
use App\Repositories\Contracts\ChatHistoryRepositoryInterface;

class AutocloseChatActionFactory
{
    public static function make(): AutocloseChatService
    {
        $chatHistoryRepository = app(ChatHistoryRepositoryInterface::class);
        $groupsAction = app(GroupsAction::class);

        return new AutocloseChatService($chatHistoryRepository, $groupsAction);
    }
}
