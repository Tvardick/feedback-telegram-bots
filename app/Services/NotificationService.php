<?php

namespace App\Services;

use App\Enums\BotType;
use App\Models\User;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function __construct(
        private readonly TelegramBotService $botService,
        private readonly AuthTokenRepositoryInterface $authTokenRepository,
        private readonly AuthMessageBuilderService $messageBuilder,
        private readonly TelegramKeyboardService $keyboardService,
    ) {}

    /**
     * Send notification to all users except specified exclusions.
     *
     * @param  string  $message  The message to send
     * @param  User  $sender  The user sending the notification
     * @param  array  $excludeUserIds  Array of user IDs to exclude from notification
     * @return array{sent: int, failed: int, details: array} Results of the notification
     */
    public function notifyAllUsers(string $message, User $sender, array $excludeUserIds = []): array
    {
        $this->validateSenderPermissions($sender);

        $users = $this->getNotifiableUsers($excludeUserIds);

        $results = [
            'sent' => 0,
            'failed' => 0,
            'details' => [],
        ];

        foreach ($users as $user) {
            try {
                $result = $this->botService->informerBot()->sendMessage([
                    'chat_id' => $user->telegram_chat_id,
                    'text' => $message,
                ]);

                if ($result instanceof \Telegram\Bot\Objects\Message) {
                    $results['sent']++;
                } else {
                    $results['failed']++;
                    $results['details'][] = "Failed to send to user {$user->username} (ID: {$user->id})";
                }
            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][] = "Exception for user {$user->username}: {$e->getMessage()}";

                Log::error('Failed to send notification', [
                    'user_id' => $user->id,
                    'username' => $user->username,
                    'telegram_chat_id' => $user->telegram_chat_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->sendResultsToSender($sender, $results);

        Log::info('Bulk notification completed', [
            'sender_id' => $sender->id,
            'total_users' => $users->count(),
            'sent' => $results['sent'],
            'failed' => $results['failed'],
        ]);

        return $results;
    }

    /**
     * Send feedback bot notification to all users.
     *
     * @param  User  $sender  The admin user sending the notification
     * @return array Results of the notification
     */
    public function notifyAboutFeedbackBot(User $sender): array
    {
        $message = __('messages.notify_feedback_bot');
        $excludeIds = [config('telegram.test.user_id')];

        return $this->notifyAllUsers($message, $sender, $excludeIds);
    }

    /**
     * Validate that the sender has permission to send notifications.
     *
     * @throws \Exception
     */
    private function validateSenderPermissions(User $sender): void
    {
        if (! $sender->role->isAdmin()) {
            throw new \Exception(__('messages.you_are_not_a_superuser'));
        }
    }

    /**
     * Get all users that should receive notifications.
     */
    private function getNotifiableUsers(array $excludeUserIds): Collection
    {
        $query = User::query();

        if (! empty($excludeUserIds)) {
            $query->whereNotIn('id', $excludeUserIds);
        }

        return $query->get();
    }

    /**
     * Send notification results back to the sender.
     */
    private function sendResultsToSender(User $sender, array $results): void
    {
        $message = "Повідомлення було доставленно {$results['sent']} разів";

        if ($results['failed'] > 0) {
            $message .= "\nПомилок: {$results['failed']}";
        }

        try {
            $this->botService->informerBot()->sendMessage([
                'chat_id' => $sender->telegram_chat_id,
                'text' => $message,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send results to sender', [
                'sender_id' => $sender->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function sendAuthSuccessNotification(string $token, array $userInfo): void
    {
        try {
            Log::debug('Starting auth success notification', [
                'token' => substr($token, 0, 8).'...',
                'userInfo_structure' => array_keys($userInfo),
            ]);

            // Отримуємо chat_id з токену
            $authToken = $this->authTokenRepository->findByToken($token);
            Log::debug('Auth token lookup result', [
                'found' => ! is_null($authToken),
                'chat_id' => $authToken?->telegram_chat_id ?? 'null',
            ]);

            if (! $authToken) {
                Log::warning('Auth token not found for notification', ['token' => substr($token, 0, 8).'...']);

                return;
            }

            $chat_id = $authToken->telegram_chat_id;

            // Check bot source from metadata
            $botSource = $authToken->metadata['bot_source'] ?? 'informer';

            Log::debug('Preparing to send message', [
                'chat_id' => $chat_id,
                'bot_source' => $botSource,
                'message_preview' => 'success_message',
            ]);

            if ($botSource === 'feedback') {
                // Send FeedbackBot success message to FeedbackBot
                $message = $this->messageBuilder->buildFeedbackBotSuccessMessage($userInfo);

                $result = $this->botService->feedbackBot()->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => $message,
                    'parse_mode' => 'Markdown',
                ]);
            } else {
                // Send InformerBot success message to InformerBot (default)
                $message = $this->messageBuilder->buildSuccessMessage($userInfo);

                // Get cabinetMenu keyboard for authenticated user
                $keyboard = $this->getCabinetMenuKeyboard();

                $result = $this->botService->informerBot()->sendMessage([
                    'chat_id' => $chat_id,
                    'text' => $message,
                    'parse_mode' => 'Markdown',
                    'reply_markup' => $keyboard,
                ]);
            }

            Log::debug('Message send result', [
                'success' => ! is_null($result),
                'result_type' => gettype($result),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send auth success notification', [
                'token' => substr($token, 0, 8).'...',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    public function sendAuthFailureNotification(string $token, string $error): void
    {
        try {
            Log::debug('Starting auth failure notification', [
                'token' => substr($token, 0, 8).'...',
                'error' => $error,
                'timestamp' => now()->toISOString(),
            ]);

            // Отримуємо chat_id з токену
            $authToken = $this->authTokenRepository->findByToken($token);

            if (! $authToken) {
                Log::warning('Auth token not found for failure notification', [
                    'token' => substr($token, 0, 8).'...',
                    'timestamp' => now()->toISOString(),
                ]);

                return;
            }

            $chat_id = $authToken->telegram_chat_id;

            // Check bot source from metadata
            $botSource = $authToken->metadata['bot_source'] ?? 'informer';

            $message = $this->messageBuilder->buildFailureMessage($error);

            Log::debug('Preparing to send failure message', [
                'chat_id' => $chat_id,
                'bot_source' => $botSource,
                'token' => substr($token, 0, 8).'...',
                'message_length' => strlen($message),
                'message_hash' => md5($message),
                'auth_token_status' => $authToken->status->value,
                'auth_token_expires' => $authToken->expires_at->toISOString(),
                'message_preview' => substr($message, 0, 100).'...',
            ]);

            $messageParams = [
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ];

            // Only add keyboard for InformerBot
            if ($botSource === 'informer') {
                // Get retry keyboard for failed authentication
                $keyboard = $this->getAuthRetryKeyboard();

                if ($keyboard) {
                    $messageParams['reply_markup'] = $keyboard;
                }
            }

            Log::debug('Sending failure message with params', [
                'chat_id' => $chat_id,
                'bot_source' => $botSource,
                'has_reply_markup' => isset($messageParams['reply_markup']),
                'params_count' => count($messageParams),
            ]);

            // Send to appropriate bot
            if ($botSource === 'feedback') {
                $result = $this->botService->feedbackBot()->sendMessage($messageParams);
            } else {
                $result = $this->botService->informerBot()->sendMessage($messageParams);
            }

            // Enhanced result logging
            if ($result instanceof \Telegram\Bot\Objects\Message) {
                Log::info('Failure message sent successfully', [
                    'chat_id' => $chat_id,
                    'message_id' => $result->getMessageId(),
                    'token' => substr($token, 0, 8).'...',
                    'telegram_date' => $result->getDate(),
                    'result_type' => 'Message Object',
                ]);
            } else {
                Log::warning('Failure message send returned unexpected result', [
                    'chat_id' => $chat_id,
                    'token' => substr($token, 0, 8).'...',
                    'result_type' => gettype($result),
                    'result_value' => $result,
                    'is_null' => is_null($result),
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to send auth failure notification', [
                'token' => substr($token, 0, 8).'...',
                'chat_id' => $chat_id ?? 'unknown',
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Get cabinetMenu keyboard for authenticated users
     */
    private function getCabinetMenuKeyboard()
    {
        try {
            $menuData = $this->keyboardService->getButtonWithDescription('cabinetMenu', BotType::INFORMER);

            return $menuData['keyboard'] ?? null;
        } catch (\Exception $e) {
            Log::warning('Could not get cabinetMenu keyboard', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get retry keyboard for failed authentication
     */
    private function getAuthRetryKeyboard()
    {
        try {
            // Create buttons array for the keyboard
            $buttons = [
                [
                    'text' => '🔄 Спробувати ще раз',
                    'callback_data' => 'retryAuth',
                ],
                [
                    'text' => '📞 Зв\'язатись з підтримкою',
                    'url' => 'https://t.me/Dominet_support_bot',
                ],
                [
                    'text' => '🏠 Головне меню',
                    'callback_data' => 'start',
                ],
            ];

            // Return JSON encoded keyboard using rowBuilder with 1 column
            return \App\Helpers\Telegram\Keyboard::make()
                ->inline()
                ->rowBuilder($buttons, 1);
        } catch (\Exception $e) {
            Log::warning('Could not create auth retry keyboard', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
