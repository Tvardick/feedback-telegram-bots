<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class CallbackNotificationService
{
    public function __construct(
        private readonly TelegramBotService $botService,
    ) {}

    /**
     * Send error notification to user.
     *
     * @param User $user User to notify
     * @param string $operation Operation that failed
     * @param string $error Error message
     * @return bool Success status
     */
    public function sendErrorNotification(User $user, string $operation, string $error): bool
    {
        try {
            $message = "Помилка при {$operation}: {$error}";
            
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => $message,
            ]);

            Log::info('Error notification sent', [
                'user_id' => $user->id,
                'operation' => $operation,
                'error' => $error,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send error notification', [
                'user_id' => $user->id,
                'operation' => $operation,
                'original_error' => $error,
                'notification_error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send success notification to user.
     *
     * @param User $user User to notify
     * @param string $message Success message
     * @return bool Success status
     */
    public function sendSuccessNotification(User $user, string $message): bool
    {
        try {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => $message,
            ]);

            Log::info('Success notification sent', [
                'user_id' => $user->id,
                'message' => $message,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send success notification', [
                'user_id' => $user->id,
                'message' => $message,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send callback operation result notification.
     *
     * @param User $user User to notify
     * @param array $result Operation result from service
     * @param string $errorContext Context for error messages
     * @return bool Success status
     */
    public function sendOperationResult(User $user, array $result, string $errorContext): bool
    {
        if ($result['success']) {
            return $this->sendSuccessNotification($user, $result['message']);
        } else {
            return $this->sendErrorNotification($user, $errorContext, $result['message']);
        }
    }

    /**
     * Send callback-specific notification with context.
     *
     * @param User $user User to notify
     * @param string $callbackType Type of callback (e.g., 'ticket_assignment', 'staff_block')
     * @param string $message Message to send
     * @param array $context Additional context for logging
     * @return bool Success status
     */
    public function sendCallbackNotification(User $user, string $callbackType, string $message, array $context = []): bool
    {
        try {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => $message,
            ]);

            Log::info('Callback notification sent', array_merge([
                'user_id' => $user->id,
                'callback_type' => $callbackType,
                'message' => $message,
            ], $context));

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send callback notification', array_merge([
                'user_id' => $user->id,
                'callback_type' => $callbackType,
                'message' => $message,
                'error' => $e->getMessage(),
            ], $context));

            return false;
        }
    }

    /**
     * Send notification for invalid callback data.
     *
     * @param User $user User to notify
     * @param string $callbackData Invalid callback data
     * @return bool Success status
     */
    public function sendInvalidCallbackNotification(User $user, string $callbackData): bool
    {
        return $this->sendErrorNotification(
            $user, 
            'обробці callback', 
            'Неправильні дані callback: ' . $callbackData
        );
    }
}