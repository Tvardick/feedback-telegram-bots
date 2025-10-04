<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Bots\FeedbackBot\Services\CustomerChatSessionService;
use App\Bots\FeedbackBot\Services\MessageForwardingService;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\UserRole;
use App\Exceptions\UserLevelException;
use App\Models\User;
use App\Services\TelegramBotService;
use App\Traits\SafeTelegramMessaging;

class ChattingAction implements TelegramActionInterface
{
    use SafeTelegramMessaging;
    public function __construct(
        private readonly MessageForwardingService $messageForwardingService,
        private readonly CustomerChatSessionService $sessionService,
        private readonly TelegramBotService $botService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates instanceof MessageUpdateDTO
            && $updates->isPrivateChat()
            && ! $updates->isCommand()
            && ($updates->hasText() || $updates->hasMedia());
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        // Перевіряємо чи є у customer активна сесія
        if ($user->role === UserRole::CUSTOMER && ! $user->status->isInChat()) {
            $this->sendNoActiveSessionMessage($user);

            return;
        }

        try {
            $activeSession = $this->sessionService->findActiveSession($user);

            $this->messageForwardingService->forwardCustomerMessageToSupport(
                $user,
                $activeSession,
                $updates->getMessageID()
            );

            $this->sessionService->updateSessionActivity($user);
        } catch (UserLevelException $e) {
            // Якщо немає активної сесії, показуємо повідомлення
            if ($user->role === UserRole::CUSTOMER) {
                $this->sendNoActiveSessionMessage($user);
            }
        }
    }

    private function sendNoActiveSessionMessage(User $user): void
    {
        $keyboard = [
            'inline_keyboard' => [[
                [
                    'text' => '💬 Почати нову розмову з підтримкою',
                    'callback_data' => 'help_me',
                ],
            ]],
        ];

        $message = "❌ *У вас немає активної сесії з підтримкою*\n\n".
                  "🕐 Для отримання допомоги потрібно спочатку почати розмову.\n\n".
                  "💡 *Як почати:*\n".
                  "• Натисніть кнопку нижче\n".
                  "• Або використайте команду /chat\n\n".
                  '⏰ *Час роботи підтримки:* 08:00 - 23:00 (Київ)';

        $this->safeSendMessage($user, [
            'chat_id' => $user->telegram_chat_id,
            'text' => $message,
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode($keyboard),
        ], 'feedback');
    }
}
