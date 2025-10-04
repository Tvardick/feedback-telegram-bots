<?php

namespace App\Traits;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Support\Facades\Log;

trait SafeTelegramMessaging
{
    /**
     * Safely send message to user, checking if user is not blocked
     */
    protected function safeSendMessage(User $user, array $messageParams, string $botType = 'feedback'): bool
    {
        // Перевіряємо чи користувач не заблокований
        if ($user->status === UserStatus::BLOCKED) {
            Log::debug('Skipping message to blocked user', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id,
                'bot_type' => $botType,
            ]);
            return false;
        }

        try {
            $bot = $botType === 'feedback' 
                ? $this->botService->feedbackBot() 
                : $this->botService->informerBot();
                
            $bot->sendMessage($messageParams);
            
            return true;
            
        } catch (\Telegram\Bot\Exceptions\TelegramResponseException $e) {
            // Якщо бот заблокований, оновлюємо статус користувача
            if (str_contains($e->getMessage(), 'bot was blocked by the user')) {
                Log::info('Bot was blocked by user, updating status', [
                    'user_id' => $user->id,
                    'chat_id' => $user->telegram_chat_id,
                    'bot_type' => $botType,
                ]);
                
                $user->update([
                    'status' => UserStatus::BLOCKED,
                    'has_access' => false,
                ]);
                
                return false;
            }
            
            // Інші помилки логуємо як warning
            Log::warning('Failed to send Telegram message', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id,
                'bot_type' => $botType,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ]);
            
            return false;
            
        } catch (\Exception $e) {
            Log::error('Unexpected error while sending Telegram message', [
                'user_id' => $user->id,
                'chat_id' => $user->telegram_chat_id,
                'bot_type' => $botType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return false;
        }
    }

    /**
     * Check if user can receive messages
     */
    protected function canReceiveMessages(User $user): bool
    {
        return $user->status !== UserStatus::BLOCKED;
    }
}