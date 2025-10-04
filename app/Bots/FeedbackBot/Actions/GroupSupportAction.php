<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Bots\FeedbackBot\Services\GroupContextService;
use App\Bots\FeedbackBot\Services\MediaMessageService;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Models\User;

class GroupSupportAction implements TelegramActionInterface
{
    public function __construct(
        private readonly GroupContextService $groupContextService,
        private readonly MediaMessageService $mediaMessageService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates instanceof MessageUpdateDTO
            && $updates->isGroupChat();
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        $groupChatId = $updates->getGroupChatID();

        // Find group and validate context
        $group = $this->groupContextService->findGroupByTelegramChatId(
            $groupChatId,
            (int) $user->telegram_chat_id
        );

        // Validate support user can respond
        $this->groupContextService->validateSupportCanRespond($user, $group);

        // Get active group state and customer
        $groupState = $this->groupContextService->getActiveGroupState($group);
        $customer = $this->groupContextService->getCustomerFromGroupState($groupState);

        // Process message and send response to customer as bot
        $this->mediaMessageService->processMessageAndRespond($updates, $customer);
    }
}
