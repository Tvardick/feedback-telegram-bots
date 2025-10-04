<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\ChatMemberUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\UserStatus;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use Illuminate\Support\Facades\Log;

class ChatMemberAction implements TelegramActionInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly TelegramBotService $botService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates instanceof ChatMemberUpdateDTO;
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        /** @var ChatMemberUpdateDTO $updates */
        Log::info('Processing chat member update', [
            'user_id' => $user->id,
            'chat_id' => $updates->chat_id,
            'old_status' => $updates->old_status,
            'new_status' => $updates->new_status,
        ]);

        // Обробка зміни статусу бота в чаті
        match ($updates->new_status) {
            'member' => $this->handleBotUnblocked($user),
            'kicked' => $this->handleBotBlocked($user),
            default => Log::debug('Unhandled chat member status', [
                'status' => $updates->new_status,
                'user_id' => $user->id,
            ])
        };
    }

    /**
     * Handle when user unblocks the bot
     */
    private function handleBotUnblocked(User $user): void
    {
        // Оновити статус користувача на активний
        $user->update([
            'status' => UserStatus::ACTIVE,
            'has_access' => true,
        ]);

        Log::info('User unblocked the bot', [
            'user_id' => $user->id,
            'telegram_chat_id' => $user->telegram_chat_id,
        ]);

        // Надіслати вітальне повідомлення (опціонально)
        try {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => '👋 Дякуємо, що розблокували бота! Тепер ви знову будете отримувати повідомлення.',
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to send unblock welcome message', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle when user blocks the bot
     */
    private function handleBotBlocked(User $user): void
    {
        // Оновити статус користувача на заблокований
        $user->update([
            'status' => UserStatus::BLOCKED,
            'has_access' => false,
        ]);

        Log::info('User blocked the bot', [
            'user_id' => $user->id,
            'telegram_chat_id' => $user->telegram_chat_id,
        ]);

        // Закрити активні чати якщо є
        $user->chatHistories()
            ->whereNull('closed_at')
            ->update([
                'closed_at' => now(),
                'state' => \App\Enums\ChatHistoryState::CLOSED,
            ]);
    }
}
