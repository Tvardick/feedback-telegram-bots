<?php

namespace App\Actions;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthMessageBuilderService;
use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use Illuminate\Support\Facades\Log;

class AuthenticationAction
{
    public function __construct(
        private TelegramBotService $botService,
        private TelegramAuthService $authService,
        private UserRepositoryInterface $userRepository,
        private AuthMessageBuilderService $messageBuilder,
    ) {}

    public function handleAuthCommand(string $chat_id): void
    {
        $user = $this->userRepository->findByTelegramId($chat_id);
        
        // Перевіряємо чи користувач вже автентифікований
        if ($user && $user->hasAccount()) {
            $this->sendAlreadyAuthenticatedMessage($chat_id);
            return;
        }

        try {
            Log::debug('Handling Auth Command', ['chat_id' => $chat_id]);
            $authUrl = $this->authService->generateAuthUrl($chat_id);

            $keyboard = [
                'inline_keyboard' => [[
                    [
                        'text' => '🔐 Увійти в особистий кабінет',
                        'web_app' => ['url' => $authUrl],
                    ],
                ]],
            ];

            $message = "🔐 *Вхід в особистий кабінет*\n\n".
                      "Для доступу до інформації про ваші послуги натисніть кнопку нижче.\n\n".
                      "🛡️ *Безпека:*\n".
                      "• Дані передаються через захищене з'єднання\n".
                      "• Паролі не зберігаються в історії чату\n".
                      "• Автоматичне закриття сесії через 10 хвилин\n\n".
                      '❓ Якщо у вас немає облікових даних, зверніться до служби підтримки.';

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to handle Auth Command', [
                'chat_id' => $chat_id, 'message' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => '❌ Виникла помилка. Спробуйте пізніше або зверніться до підтримки.',
            ]);
        }
    }

    private function sendAlreadyAuthenticatedMessage(string $chat_id): void
    {
        $keyboard = [
            'inline_keyboard' => [[
                [
                    'text' => '🏠 Відкрити особистий кабінет',
                    'callback_data' => 'cabinetMenu',
                ],
            ]],
        ];

        $message = "✅ *Ви вже автентифіковані!*\n\n".
                  "🏠 Ваш особистий кабінет доступний для використання.\n\n".
                  "📋 *Доступні дії:*\n".
                  "• Перегляд балансу та тарифів\n".
                  "• Історія платежів\n".
                  "• Управління послугами\n".
                  "• Налаштування нагадувань\n\n".
                  'ℹ️ Використовуйте кнопку нижче для швидкого доступу.';

        $this->botService->informerBot()->sendMessage([
            'chat_id' => $chat_id,
            'text' => $message,
            'parse_mode' => 'Markdown',
            'reply_markup' => json_encode($keyboard),
        ]);
    }

    public function handleBalanceCommand(string $chat_id): void
    {
        $user = $this->userRepository->findByTelegramId($chat_id);

        if (! $user || ! $user->hasAccount()) {
            $this->handleAuthCommand($chat_id);
        }

        try {
            $balance = $this->authService->getUserBalance($chat_id);

            if (isset($balance['error'])) {
                $this->sendAuthRequiredMessage($chat_id);

                return;
            }

            $message = "💰 *Ваш баланс*\n\n".
                      '💵 Поточний баланс: *'.($balance['balance'] ?? 'Н/Д')." грн*\n\n".
                      'ℹ️ Для детальної інформації про послуги використовуйте /account';

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get Balance', [
                'chat_id' => $chat_id, 'message' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => '❌ Не вдалося отримати інформацію про баланс. Спробуйте пізніше.',
            ]);
        }
    }

    public function handleAccountCommand(string $chat_id): void
    {
        $user = $this->userRepository->findByTelegramId($chat_id);
        if (! $user || ! $user->hasAccount()) {
            $this->handleAuthCommand($chat_id);
        }
        try {
            $accountInfo = $this->authService->getUserAccountInfo($chat_id);
            if (isset($accountInfo['error'])) {
                $this->sendAuthRequiredMessage($chat_id);

                return;
            }
            Log::debug('What happend when I try use /account command', $accountInfo);
            $message = $this->messageBuilder->buildAccountSummaryMessage($accountInfo);
            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get Account Info', [
                'chat_id' => $chat_id, 'message' => $e->getMessage(),
            ]);
            $this->botService->informerBot()->sendMessage([
                'chat_id' => $chat_id,
                'text' => '❌ Не вдалося отримати інформацію про обліковий запис. Спробуйте пізніше.',
            ]);
        }
    }

    private function sendAuthRequiredMessage(string $chat_id): void
    {
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $chat_id,
            'text' => '🔒 Для доступу до цієї інформації потрібна аутентифікація.\n\n'.
                      'Використовуйте команду /login для входу в особистий кабінет.',
        ]);
    }
}
