<?php

namespace App\Services;

use App\Bots\FeedbackBot\Services\GroupContextService;
use App\Bots\FeedbackBot\Services\MessageForwardingService;
use App\DTO\Telegram\EditedMessageUpdateDTO;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class EditedMessageService
{
    public function __construct(
        private readonly TelegramBotService $botService,
        private readonly MessageForwardingService $messageForwardingService,
        private readonly GroupContextService $groupContextService,
    ) {}

    /**
     * Process edited message from user.
     */
    public function processEditedMessage(EditedMessageUpdateDTO $editedMessage, User $user): void
    {
        Log::info('Processing edited message', [
            'user_id' => $user->id,
            'message_id' => $editedMessage->message_id,
            'chat_id' => $editedMessage->chat_id,
            'chat_type' => $editedMessage->chat_type,
            'text' => $editedMessage->text,
        ]);

        try {
            if ($this->isPrivateChat($editedMessage)) {
                $this->handlePrivateChatEdit($editedMessage, $user);
            } elseif ($this->isGroupChat($editedMessage)) {
                $this->handleGroupChatEdit($editedMessage, $user);
            }
        } catch (\Exception $e) {
            Log::error('Failed to process edited message', [
                'user_id' => $user->id,
                'message_id' => $editedMessage->message_id,
                'error' => $e->getMessage(),
            ]);

            $this->sendEditErrorNotification($user, $e->getMessage());
        }
    }

    /**
     * Handle edited message in private chat (customer editing their message).
     */
    private function handlePrivateChatEdit(EditedMessageUpdateDTO $editedMessage, User $user): void
    {
        // For private chats, we need to forward the edited message to support
        $this->messageForwardingService->forwardEditedMessageToSupport($editedMessage, $user);

        Log::info('Forwarded edited message to support', [
            'user_id' => $user->id,
            'message_id' => $editedMessage->message_id,
        ]);
    }

    /**
     * Handle edited message in group chat (support editing their response).
     */
    private function handleGroupChatEdit(EditedMessageUpdateDTO $editedMessage, User $user): void
    {
        // For group chats, we need to forward the edited message to customer
        $group_state = $this->groupContextService->findUserActiveGroup($user);
        $customer = $this->groupContextService->getCustomerFromGroupState($group_state);
        $this->messageForwardingService->forwardEditedMessageToCustomer($editedMessage, $user, $customer);

        Log::info('Forwarded edited message to customer', [
            'support_user_id' => $user->id,
            'customer_id' => $customer->id,
            'message_id' => $editedMessage->message_id,
        ]);
    }

    /**
     * Check if the message is from private chat.
     */
    private function isPrivateChat(EditedMessageUpdateDTO $editedMessage): bool
    {
        return $editedMessage->chat_type === 'private';
    }

    /**
     * Check if the message is from group chat.
     */
    private function isGroupChat(EditedMessageUpdateDTO $editedMessage): bool
    {
        return $editedMessage->chat_type === 'group' || $editedMessage->chat_type === 'supergroup';
    }

    /**
     * Send error notification to user when edit processing fails.
     */
    private function sendEditErrorNotification(User $user, string $error): void
    {
        try {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => 'Помилка при обробці відредагованого повідомлення: '.$error,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send edit error notification', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
