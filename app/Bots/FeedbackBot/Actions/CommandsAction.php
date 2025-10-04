<?php

namespace App\Bots\FeedbackBot\Actions;

use App\Bots\FeedbackBot\Services\ChatStatisticsService;
use App\Bots\FeedbackBot\Services\FeedbackLogService;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\BotType;
use App\Enums\UserRole;
use App\Exceptions\UserLevelException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\CreditService;
use App\Services\NotificationService;
use App\Services\StaffManagementService;
use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use App\Services\TelegramKeyboardService;

class CommandsAction implements TelegramActionInterface
{
    private readonly User $user;

    private readonly MessageUpdateDTO $updates;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly TelegramBotService $botService,
        private readonly FeedbackLogService $log,
        private readonly TelegramKeyboardService $keyboardService,
        private readonly GroupsAction $groupsAction,
        private readonly ChatStatisticsService $chatStatisticsService,
        private readonly NotificationService $notificationService,
        private readonly StaffManagementService $staffManagementService,
        private readonly CreditService $creditService,
        private readonly TelegramAuthService $authService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates instanceof MessageUpdateDTO
            && $updates->isCommand();
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        $this->user = $user;
        $this->updates = $updates;

        $command = $updates->getCommand();

        $cases = [
            'start' => fn () => $this->makeStartAction(),
            'help' => fn () => $this->makeHelpMessage(),
            'reg' => fn () => $this->makeRegAction(),
            'chat' => fn () => $this->makeStartChat(),
            'end' => fn () => $this->makeStopChat(),
            'stat' => fn () => $this->makeStat(),
            'notify' => fn () => $this->makeNotify(),
            'staff' => fn () => $this->manageStaffAccess(),
            'login' => fn () => $this->handleLoginCommand(),
            'balance' => fn () => $this->handleBalanceCommand(),
            'credit' => fn () => $this->handleCreditCommand(),
        ];
        if (array_key_exists($command, $cases)) {
            $cases[$command]();
        } else {
            throw new UserLevelException(__('exceptions.wrong_command'));
        }
    }

    private function makeRegAction(): void
    {
        $keyboardData = $this->keyboardService->getButtonWithDescription('registration', BotType::FEEDBACK);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $keyboardData['description'],
            'reply_markup' => $keyboardData['keyboard'],
        ]);
    }

    private function makeStartAction(): void
    {
        try {
            $keyboardData = $this->keyboardService->getButtonWithDescription('start', BotType::FEEDBACK);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $keyboardData['description'],
                'reply_markup' => $keyboardData['keyboard'],
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->log->error($e, $this->updates, $this->user);
            $this->sendFallbackStartMessage();
        }
    }

    private function sendFallbackStartMessage(): void
    {
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => __('messages.start'),
        ]);
    }

    private function makeStartChat(): void
    {
        if ($this->user->role->isSupport()) {
            throw new UserLevelException(__('exceptions.access_denied'));
        }

        $this->groupsAction->setStartChatting($this->user);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => __('messages.chatting'),
        ]);
    }

    private function makeStopChat(): void
    {
        $this->groupsAction->setStopChatting($this->user);

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => __('messages.stopChatting'),
        ]);
    }

    private function makeStat(): void
    {
        $prettyStat = $this->chatStatisticsService->getPrettyTotalChats();
        $users = User::all()->count();
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => __('messages.show_pretty_stat, :user :chats', ['user' => $users, 'chats' => $prettyStat]),
        ]);
    }

    private function makeNotify(): void
    {
        try {
            $this->notificationService->notifyAboutFeedbackBot($this->user);
        } catch (\Exception $e) {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $e->getMessage(),
            ]);
        }
    }

    private function makeHelpMessage(): void
    {
        try {
            $message = $this->buildHelpMessage();

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Exception $e) {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => 'Виникла помилка при отриманні довідки. Спробуйте пізніше.',
            ]);
        }
    }

    private function buildHelpMessage(): string
    {
        $baseMessage = "🤖 *FeedbackBot - Бот служби підтримки Dominet*\n\n".
                      "Цей бот призначений для зв'язку з службою підтримки та отримання базової інформації про ваш рахунок.\n\n";

        if ($this->user->role === UserRole::CUSTOMER) {
            return $baseMessage.
                   "👤 *Ваша роль:* Клієнт\n\n".
                   "📋 *Доступні команди:*\n".
                   "/start - Запустити бота\n".
                   "/help - Показати цю довідку\n".
                   "/login - Увійти в особистий кабінет\n".
                   "/balance - Переглянути баланс рахунку\n".
                   "/credit - Перевірити можливість кредитування\n".
                   "/chat - Почати розмову з підтримкою\n".
                   "/end - Завершити розмову з підтримкою\n\n".
                   "💬 *Як отримати допомогу:*\n".
                   "• Використайте /chat щоб почати розмову\n".
                   "• Опишіть вашу проблему детально\n".
                   "• Очікуйте на відповідь спеціаліста\n\n".
                   "🏠 *Повний особистий кабінет:*\n".
                   "Для розширеного функціоналу перейдіть до @Dominet\\_bot\n\n".
                   '⏰ *Час роботи підтримки:* 08:00 - 23:00 (Київ)';

        } elseif ($this->user->role === UserRole::SUPPORT) {
            return $baseMessage.
                   "👥 *Ваша роль:* Співробітник підтримки\n\n".
                   "📋 *Доступні команди:*\n".
                   "/start - Запустити бота\n".
                   "/help - Показати цю довідку\n".
                   "/login - Увійти в особистий кабінет\n".
                   "/balance - Переглянути баланс рахунку\n".
                   "/credit - Перевірити можливість кредитування\n".
                   "/chat - Почати прийом звернень\n".
                   "/end - Завершити роботу з клієнтами\n".
                   "/stat - Переглянути статистику\n".
                   "/notify - Надіслати сповіщення\n\n".
                   "🔧 *Особливості роботи:*\n".
                   "• Ви можете приймати звернення від клієнтів\n".
                   "• Відповідайте швидко та професійно\n".
                   "• Використовуйте /end для завершення зміни\n\n".
                   '⏰ *Робочий час:* 08:00 - 23:00 (Київ)';

        } elseif ($this->user->role === UserRole::ADMIN) {
            return $baseMessage.
                   "👑 *Ваша роль:* Адміністратор\n\n".
                   "📋 *Доступні команди:*\n".
                   "/start - Запустити бота\n".
                   "/help - Показати цю довідку\n".
                   "/login - Увійти в особистий кабінет\n".
                   "/balance - Переглянути баланс рахунку\n".
                   "/credit - Перевірити можливість кредитування\n".
                   "/chat - Почати прийом звернень\n".
                   "/end - Завершити роботу з клієнтами\n".
                   "/stat - Переглянути статистику системи\n".
                   "/notify - Надіслати масове сповіщення\n".
                   "/staff - Управління персоналом\n\n".
                   "🔧 *Адміністративні функції:*\n".
                   "• Повний доступ до всіх команд\n".
                   "• Управління співробітниками\n".
                   "• Перегляд розширеної статистики\n".
                   "• Надсилання масових повідомлень\n\n".
                   '⚙️ *Система працює цілодобово*';
        }

        return $baseMessage.'❌ Невідома роль користувача.';
    }

    private function manageStaffAccess(): void
    {
        try {
            $this->staffManagementService->displayStaffAccessInterface($this->user);
        } catch (\Exception $e) {
            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle /login command - adapted for feedback bot
     */
    private function handleLoginCommand(): void
    {
        // Перевіряємо чи користувач вже автентифікований
        if ($this->user->hasAccount()) {
            $this->sendAlreadyAuthenticatedMessage();

            return;
        }

        try {
            // Generate auth URL (same logic as AuthenticationAction)
            $authUrl = $this->authService->generateAuthUrl($this->user->telegram_chat_id, 'feedback');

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

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard),
            ]);

        } catch (\Exception $e) {
            $this->log->error($e, $this->updates, $this->user);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Виникла помилка. Спробуйте пізніше або зверніться до підтримки.',
            ]);
        }
    }

    private function sendAlreadyAuthenticatedMessage(): void
    {
        $message = "✅ *Ви вже автентифіковані!*\n\n".
                  "🏠 Ваш особистий кабінет доступний для використання.\n\n".
                  "📋 *Доступні дії:*\n".
                  "• Перегляд балансу командою /balance\n".
                  "• Управління послугами\n".
                  "• Налаштування нагадувань\n\n".
                  'ℹ️ Використовуйте доступні команди бота для роботи з особистим кабінетом.';

        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $message,
            'parse_mode' => 'Markdown',
        ]);
    }

    /**
     * Handle /balance command - adapted for feedback bot
     */
    private function handleBalanceCommand(): void
    {
        if (! $this->user->hasAccount()) {
            $this->handleLoginCommand();

            return;
        }

        try {
            $balance = $this->authService->getUserBalance($this->user->telegram_chat_id);

            if (isset($balance['error'])) {
                $this->sendAuthRequiredMessage();

                return;
            }

            $message = "💰 *Ваш баланс*\n\n".
                      '💵 Поточний баланс: *'.($balance['balance'] ?? 'Н/Д')." грн*\n\n".
                      'ℹ️ Для детальної інформації про послуги використовуйте /login';

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);

        } catch (\Exception $e) {
            $this->log->error($e, $this->updates, $this->user);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Не вдалося отримати інформацію про баланс. Спробуйте пізніше.',
            ]);
        }
    }

    /**
     * Handle /credit command - adapted for feedback bot
     */
    private function handleCreditCommand(): void
    {
        if (! $this->user->hasAccount()) {
            $this->sendAuthRequiredMessage();

            return;
        }

        try {
            $creditInfo = $this->creditService->getCreditInfo($this->user);

            if (isset($creditInfo['error'])) {
                $this->botService->feedbackBot()->sendMessage([
                    'chat_id' => $this->user->telegram_chat_id,
                    'text' => '❌ Не вдалося отримати інформацію про кредит: '.$creditInfo['error'],
                ]);

                return;
            }

            if (! $creditInfo['credit_available']) {
                $this->botService->feedbackBot()->sendMessage([
                    'chat_id' => $this->user->telegram_chat_id,
                    'text' => "💳 *Кредитування послуг*\n\n".
                              "❌ На жаль, кредитування для вашого рахунку недоступне.\n\n".
                              "🔍 Можливі причини:\n".
                              "• Недостатньо історії платежів\n".
                              "• Наявні заборгованості\n".
                              "• Тарифні обмеження\n\n".
                              '📞 Для детальної консультації зверніться до служби підтримки.',
                    'parse_mode' => 'Markdown',
                ]);

                return;
            }

            // Credit is available - show activation options
            $keyboard = [
                'inline_keyboard' => [
                    [
                        [
                            'text' => '✅ Активувати кредит',
                            'callback_data' => 'activate_credit',
                        ],
                    ],
                    [
                        [
                            'text' => '📞 Зв\'язатись з підтримкою',
                            'callback_data' => 'help_me',
                        ],
                    ],
                ],
            ];

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => "💳 *Кредитування послуг*\n\n".
                          "✅ Кредитування доступне!\n".
                          "📅 Доступно днів: *{$creditInfo['days_available']}*\n\n".
                          "ℹ️ Кредит дозволяє користуватися послугами навіть при нульовому балансі.\n\n".
                          '⚠️ *Увага:* Після закінчення кредитного періоду необхідно поповнити рахунок.',
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard),
            ]);

        } catch (\Exception $e) {
            $this->log->error($e, $this->updates, $this->user);

            $this->botService->feedbackBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Виникла помилка при перевірці можливості кредитування. Спробуйте пізніше або зверніться до підтримки.',
            ]);
        }
    }

    /**
     * Send authentication required message for feedback bot
     */
    private function sendAuthRequiredMessage(): void
    {
        $this->botService->feedbackBot()->sendMessage([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => "🔒 Для доступу до цієї інформації потрібна аутентифікація.\n\n".
                      'Використовуйте команду /login для входу в особистий кабінет.',
        ]);
    }
}
