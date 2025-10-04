<?php

namespace App\Bots\InformerBot\Actions;

use App\Actions\AuthenticationAction;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\BotType;
use App\Exceptions\UserLevelException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;
use App\Services\TelegramLogService;
use Illuminate\Support\Facades\Log;

class CommandsAction implements TelegramActionInterface
{
    private User $user;

    private string $command;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private TelegramBotService $botService,
        private TelegramKeyboardService $keyboardService,
        private TelegramLogService $logService,
        private AuthenticationAction $authAction,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates->isCommand();
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        Log::info('CommandAction', [
            'updates' => $updates,
            'user' => $user,
        ]);
        $this->user = $user;

        $this->command = $updates->getCommand();

        $cases = [
            'start' => fn () => $this->useStartCommand(),
            'help' => fn () => $this->useHelpCommand(),
            'login' => fn () => $this->authAction->handleAuthCommand($this->user->telegram_chat_id),
            'balance' => fn () => $this->authAction->handleBalanceCommand($this->user->telegram_chat_id),
            'account' => fn () => $this->authAction->handleAccountCommand($this->user->telegram_chat_id),
        ];
        if (array_key_exists($this->command, $cases)) {
            $cases[$this->command]();
        } else {
            throw new UserLevelException(__('exceptions.wrong_command'));
        }
    }

    private function useStartCommand(): void
    {
        $data = $this->getMenuData();

        $this->botService->informerBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $data['description'],
            'reply_markup' => $data['keyboard'],
        ]);
        Log::info('User started the Informer Bot', [
            'user_id' => $this->user->id,
            'telegram_id' => $this->user->telegram_chat_id,
        ]);
    }

    private function useHelpCommand(): void
    {
        $message = "🤖 *Інформаційний бот Dominet*\n\n".
                   "Цей бот надає доступ до інформації про ваші послуги та рахунок.\n\n".
                   "📋 *Доступні команди:*\n".
                   "/start - Запустити бота\n".
                   "/help - Показати це повідомлення\n".
                   "/login - Увійти в особистий кабінет\n".
                   "/balance - Переглянути баланс\n".
                   "/account - Детальна інформація про рахунок\n\n".
                   "💬 *Потрібна допомога?*\n".
                   "Зверніться до служби підтримки: @Dominet_support_bot\n\n".
                   'ℹ️ Для роботи з ботом спочатку пройдіть автентифікацію командою /login';

        $this->botService->informerBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $message,
        ]);

        Log::info('User requested help in Informer Bot', [
            'user_id' => $this->user->id,
            'telegram_id' => $this->user->telegram_chat_id,
        ]);
    }

    public function getMenuData(): array
    {
        try {
            $keyboard = $this->keyboardService->getButtonWithDescription($this->command, BotType::INFORMER);

            return $keyboard;
        } catch (\InvalidArgumentException $e) {
            // Log to Laravel logs
            Log::error('Error fetching button with description', [
                'command' => $this->command,
                'bot_type' => BotType::INFORMER,
                'error' => $e->getMessage(),
            ]);

            // Log to Telegram group
            $this->logService->simpleError(
                "Error fetching button with description: {$e->getMessage()}",
                [
                    'command' => $this->command,
                    'bot_type' => BotType::INFORMER->value,
                    'user_id' => $this->user->id ?? 'unknown',
                ],
                BotType::INFORMER
            );
        }
    }
}
