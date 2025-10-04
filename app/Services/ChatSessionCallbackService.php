<?php

namespace App\Services;

use App\Bots\FeedbackBot\Actions\GroupsAction;
use App\Exceptions\UserLevelException;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class ChatSessionCallbackService
{
    public function __construct(
        private readonly TelegramBotService $botService,
        private readonly GroupsAction $groupsAction,
    ) {}

    /**
     * Start chat session for customer user.
     *
     * @param  User  $user  Customer user requesting chat
     * @return array{success: bool, message: string}
     */
    public function startChatSession(User $user): array
    {
        $this->validateCustomerPermissions($user);

        try {
            $this->groupsAction->setStartChatting($user);

            Log::info('Chat session started via callback', [
                'user_id' => $user->id,
                'username' => $user->username,
                'telegram_chat_id' => $user->telegram_chat_id,
            ]);

            return [
                'success' => true,
                'message' => __('messages.chatting'),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to start chat session via callback', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Помилка при створенні чату: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Stop chat session for user.
     *
     * @param  User  $user  User requesting to stop chat
     * @return array{success: bool, message: string}
     */
    public function stopChatSession(User $user): array
    {
        try {
            $this->groupsAction->setStopChatting($user);

            Log::info('Chat session stopped via callback', [
                'user_id' => $user->id,
                'username' => $user->username,
                'telegram_chat_id' => $user->telegram_chat_id,
            ]);

            return [
                'success' => true,
                'message' => __('messages.stopChatting'),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to stop chat session via callback', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Помилка при закритті чату: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Validate that user is customer and can start chat.
     *
     * @throws \Exception
     */
    private function validateCustomerPermissions(User $user): void
    {
        if ($user->role->isSupport()) {
            throw new UserLevelException(__('exceptions.access_denied'));
        }

        if (! $user->role->isCustomer()) {
            throw new UserLevelException('Тільки клієнти можуть починати чат');
        }
    }
}
