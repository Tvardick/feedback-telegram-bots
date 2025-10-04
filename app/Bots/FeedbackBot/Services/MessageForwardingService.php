<?php

namespace App\Bots\FeedbackBot\Services;

use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\Exceptions\AppLevelException;
use App\Models\GroupState;
use App\Models\User;
use App\Services\TelegramBotService;

class MessageForwardingService
{
    public function __construct(
        private readonly TelegramBotService $telegramBotService,
        private readonly GroupContextService $groupContextService,
    ) {}

    public function forwardCustomerMessageToSupport(
        User $customer,
        GroupState $activeGroup,
        int $messageId
    ): void {
        $this->validateForwarding($customer, $activeGroup);

        $this->telegramBotService->feedbackBot()->forwardMessage([
            'chat_id' => $this->getGroupChatId($activeGroup),
            'from_chat_id' => $customer->telegram_chat_id,
            'message_id' => $messageId,
        ]);
    }

    public function forwardSupportMessageToCustomer(
        User $customer,
        GroupState $activeGroup,
        int $messageId
    ): void {
        $this->validateForwarding($customer, $activeGroup);

        $this->telegramBotService->feedbackBot()->forwardMessage([
            'chat_id' => $customer->telegram_chat_id,
            'from_chat_id' => $this->getGroupChatId($activeGroup),
            'message_id' => $messageId,
        ]);
    }

    public function validateForwarding(User $customer, GroupState $group): void
    {
        if (! $group->group) {
            throw new AppLevelException(__('exceptions.group_not_found'));
        }

        if (! $group->group->chat_id) {
            throw new AppLevelException(__('exceptions.group_chat_id_not_found'));
        }

        if ($group->user_id !== $customer->id) {
            throw new AppLevelException(__('exceptions.user_not_assigned_to_group'));
        }
    }

    /**
     * Forward edited message from customer to support group.
     */
    public function forwardEditedMessageToSupport(EditedMessageUpdateDTO $editedMessage, User $customer): void
    {
        $activeGroup = $this->groupContextService->findUserActiveGroup($customer);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $this->getGroupChatId($activeGroup),
            'text' => "📝 Клієнт відредагував повідомлення:\n\n".$editedMessage->text,
            'reply_to_message_id' => null, // Could be enhanced to reply to original forwarded message
        ]);
    }

    /**
     * Forward edited message from support to customer.
     */
    public function forwardEditedMessageToCustomer(EditedMessageUpdateDTO $editedMessage, User $support, User $customer): void
    {
        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $customer->telegram_chat_id,
            'text' => "📝 Співробітник підтримки відредагував повідомлення:\n\n".$editedMessage->text,
        ]);
    }

    private function getGroupChatId(GroupState $group): string
    {
        return $group->group->chat_id;
    }
}
