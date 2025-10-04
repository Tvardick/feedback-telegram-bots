<?php

namespace App\Bots\InformerBot\Actions;

use App\Actions\AuthenticationAction;
use App\Contracts\TelegramActionInterface;
use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\BotType;
use App\Models\User;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AuthMessageBuilderService;
use App\Services\BillingApiFacade;
use App\Services\CreditService;
use App\Services\LogoutService;
use App\Services\PaymentReminderNotificationService;
use App\Services\TelegramAuthService;
use App\Services\TelegramBotService;
use App\Services\TelegramCustomKeyboardService;
use App\Services\TelegramKeyboardService;
use App\Services\TelegramLogService;
use Illuminate\Support\Facades\Log;

class CallBackAction implements TelegramActionInterface
{
    private User $user;

    private int $message_id;

    private string $callback_data;

    public function __construct(
        private TelegramBotService $botService,
        private UserRepositoryInterface $userRepository,
        private TelegramKeyboardService $keyboardService,
        private TelegramLogService $logService,
        private AuthenticationAction $authAction,
        private TelegramAuthService $authService,
        private AuthMessageBuilderService $messageBuilder,
        private CreditService $creditService,
        private LogoutService $logoutService,
        private BillingApiFacade $billingFacade,
        private PaymentReminderRepositoryInterface $paymentReminderRepository,
        private TelegramCustomKeyboardService $customKeyboardService,
        private PaymentReminderNotificationService $notificationService,
    ) {}

    public function canHandle(TelegramUpdateDTO $updates): bool
    {
        return $updates->isCallbackQuery();
    }

    public function handle(TelegramUpdateDTO $updates, User $user): void
    {
        $this->user = $user;
        $this->message_id = $updates->getMessageID();
        $this->callback_data = $updates->getCallbackData();

        $this->parseCallbackData();
    }

    public function getMenuData(?string $callbackData = null): array
    {
        $targetCallbackData = $callbackData ?: $this->callback_data;

        try {
            $keyboard = $this->keyboardService->getButtonWithDescription($targetCallbackData, BotType::INFORMER);

            return $keyboard;
        } catch (\InvalidArgumentException $e) {
            // Log to Laravel logs
            Log::error('Error fetching button with description', [
                'callback_data' => $targetCallbackData,
                'bot_type' => BotType::INFORMER,
                'error' => $e->getMessage(),
            ]);

            // Log to Telegram group
            $this->logService->simpleError(
                "Error fetching button with description: {$e->getMessage()}",
                [
                    'callback_data' => $targetCallbackData,
                    'bot_type' => BotType::INFORMER->value,
                    'user_id' => $this->user->id ?? 'unknown',
                ],
                BotType::INFORMER
            );

            return ['description' => '', 'keyboard' => ['inline_keyboard' => []]];
        }
    }

    private function parseCallbackData(): void
    {
        try {
            // Special handling for specific callbacks
            if ($this->callback_data === 'cabinetMenu') {
                $this->handleCabinetMenu();

                return;
            }

            if ($this->callback_data === 'logOut') {
                $this->handleLogout();

                return;
            }

            if ($this->callback_data === 'activateCredit') {
                $this->handleActivateCredit();

                return;
            }

            if ($this->callback_data === 'retryAuth') {
                $this->handleRetryAuth();

                return;
            }

            if ($this->callback_data === 'reminderSettings') {
                $this->handleReminderSettings();

                return;
            }

            if ($this->callback_data === 'enableReminders') {
                $this->handleEnableReminders();

                return;
            }

            if ($this->callback_data === 'disableReminders') {
                $this->handleDisableReminders();

                return;
            }

            if ($this->callback_data === 'toggleReminders') {
                $this->handleToggleReminders();

                return;
            }

            $keyboard = $this->getMenuData();

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $keyboard['description'],
                'message_id' => $this->message_id,
                'reply_markup' => $keyboard['keyboard'],
                'parse_mode' => 'HTML',
            ]);
        } catch (\Exception $e) {
            Log::error('Error parsing callback data', [
                'callback_data' => $this->callback_data,
                'error' => $e->getMessage(),
            ]);
            $this->logService->simpleError(
                "Error parsing callback data: {$e->getMessage()}",
                [
                    'callback_data' => $this->callback_data,
                    'bot_type' => BotType::INFORMER->value,
                    'user_id' => $this->user->id ?? 'unknown',
                ],
                BotType::INFORMER
            );
        }
    }

    private function handleCabinetMenu(): void
    {
        try {
            // Check if user has account and is authenticated
            if (! $this->user || ! $this->user->hasAccount()) {
                $this->requestAuthentication();

                return;
            }

            // Try to get user account info to verify authentication
            $accountInfo = $this->authService->getUserAccountInfo($this->user->telegram_chat_id);

            if (isset($accountInfo['error'])) {
                $this->requestAuthentication();

                return;
            }

            // User is authenticated - show cabinet menu with user info
            $this->showAuthenticatedCabinetMenu($accountInfo);

        } catch (\Exception $e) {
            Log::error('Error handling cabinetMenu callback', [
                'callback_data' => $this->callback_data,
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            // Fallback to authentication request on error
            $this->requestAuthentication();
        }
    }

    private function requestAuthentication(): void
    {
        // Get current menu data for base keyboard
        $currentMenuData = $this->getMenuData('authenticationRequired');

        $authUrl = $this->authService->generateAuthUrl($this->user->telegram_chat_id, 'informer');
        // Update web_app URL for authentication button
        $modifiedKeyboard = $this->updateWebAppURL($currentMenuData, $authUrl);
        $keyboardJson = $this->customKeyboardService->toJson($modifiedKeyboard);

        $this->botService->informerBot()->editMessageText([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $currentMenuData['description'],
            'message_id' => $this->message_id,
            'reply_markup' => $keyboardJson,
            'parse_mode' => 'Markdown',
        ]);
    }

    private function updateWebAppURL(array $menuData, string $newURL): array
    {
        // Decode keyboard if it's JSON string
        $keyboardData = is_string($menuData['keyboard'])
            ? json_decode($menuData['keyboard'], true)
            : $menuData['keyboard'];

        if (isset($keyboardData['inline_keyboard'])) {
            foreach ($keyboardData['inline_keyboard'] as &$row) {
                foreach ($row as &$button) {
                    if (isset($button['web_app']) && isset($button['web_app']['url'])) {
                        $button['web_app']['url'] = $newURL;
                        break 2; // Exit both loops after finding first web_app button
                    }
                }
            }
        }

        return $keyboardData;
    }

    private function showAuthenticatedCabinetMenu(array $accountInfo): void
    {
        // Build success message using AuthMessageBuilderService
        $successMessage = $this->messageBuilder->buildSuccessMessage($accountInfo);

        // Get cabinet menu keyboard with conditional credit button
        $keyboard = $this->buildCabinetMenuKeyboard();

        $this->botService->informerBot()->editMessageText([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $successMessage,
            'message_id' => $this->message_id,
            'reply_markup' => $keyboard,
            'parse_mode' => 'Markdown',
        ]);
    }

    private function buildCabinetMenuKeyboard()
    {
        // Get standard cabinetMenu buttons from database
        $menuData = $this->getMenuData();

        // Check if user should see credit button based on credit availability
        $creditInfo = $this->getCreditAvailabilityInfo();

        if ($creditInfo && ($creditInfo['credit_allow'] ?? 'false') === 'true') {
            $daysLeft = intval($creditInfo['days'] ?? 0);
            $buttonText = $daysLeft > 0 ? "💳 Взяти кредит ({$daysLeft} днів)" : '💳 Взяти кредит';

            // Create credit button
            $creditButton = [
                'text' => $buttonText,
                'callback_data' => 'activateCredit',
            ];

            // Add credit button to the top of existing keyboard
            $modifiedKeyboard = $this->customKeyboardService->addButtonToTop($menuData, $creditButton);

            return $this->customKeyboardService->toJson($modifiedKeyboard);
        }

        // Return original keyboard if no credit button needed
        return $menuData['keyboard'] ?? json_encode(['inline_keyboard' => []]);
    }

    private function getCreditAvailabilityInfo(): ?array
    {
        try {
            if (! $this->user || ! $this->user->hasAccount()) {
                return null;
            }

            // Check credit availability for this user
            return $this->billingFacade->checkCredit($this->user->telegram_chat_id);

        } catch (\Exception $e) {
            Log::debug('Could not check credit availability for menu', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function handleLogout(): void
    {
        try {
            $result = $this->logoutService->logoutUser($this->user);

            // Get menu data for navigation after logout
            $keyboard = $this->getMenuData();

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $result['message'],
                'message_id' => $this->message_id,
                'reply_markup' => $keyboard['keyboard'],
                'parse_mode' => 'Markdown',
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling logOut callback', [
                'callback_data' => $this->callback_data,
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Виникла помилка при виході з системи. Спробуйте пізніше.',
                'message_id' => $this->message_id,
                'parse_mode' => 'Markdown',
            ]);
        }
    }

    private function handleActivateCredit(): void
    {
        try {
            if (! $this->user || ! $this->user->hasAccount()) {
                $this->requestAuthentication();

                return;
            }

            // Activate credit directly via API
            $creditResult = $this->billingFacade->getCreditInfo($this->user->telegram_chat_id);

            if (isset($creditResult['error'])) {
                $this->botService->informerBot()->editMessageText([
                    'chat_id' => $this->user->telegram_chat_id,
                    'text' => '❌ Не вдалося активувати кредит довіри. '.($creditResult['error'] ?? 'Спробуйте пізніше.'),
                    'message_id' => $this->message_id,
                    'parse_mode' => 'Markdown',
                ]);

                return;
            }

            // Build message based on activation result
            $message = $this->buildCreditActivationResultMessage($creditResult);

            // Get updated cabinet menu (credit button should disappear after activation)
            $keyboard = $this->buildCabinetMenuKeyboard();

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $message,
                'message_id' => $this->message_id,
                'reply_markup' => $keyboard,
                'parse_mode' => 'Markdown',
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling activateCredit callback', [
                'callback_data' => $this->callback_data,
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Виникла помилка при активації кредиту довіри. Спробуйте пізніше.',
                'message_id' => $this->message_id,
                'parse_mode' => 'Markdown',
            ]);
        }
    }

    private function buildCreditActivationResultMessage(array $creditResult): string
    {
        $creditSet = ($creditResult['credit_set'] ?? 'false') === 'true';
        $daysGranted = intval($creditResult['days'] ?? 7);

        if ($creditSet) {
            $message = "✅ *Кредит довіри активовано!*\n\n";
            $message .= "🎉 Ваш доступ до інтернету відновлено на **{$daysGranted} днів**.\n\n";

            $message .= "📋 *Деталі активації:*\n";
            $message .= "• Кредит успішно встановлено\n";
            $message .= "• Термін дії: {$daysGranted} днів\n";
            $message .= "• Послуги відновлено\n\n";

            $message .= "💡 *Важливо пам'ятати:*\n";
            $message .= "• Рекомендуємо поповнити рахунок до закінчення терміну\n";
            $message .= "• Послуги можуть бути призупинені після закінчення кредиту\n";
            $message .= "• Наступний кредит буде доступний після поповнення\n\n";
        } else {
            $message = "❌ *Не вдалося активувати кредит довіри*\n\n";
            $message .= "🔍 *Можливі причини:*\n";
            $message .= "• Кредит вже активовано раніше\n";
            $message .= "• Пройшов термін доступності\n";
            $message .= "• Технічні обмеження системи\n\n";

            $message .= "💰 Рекомендуємо поповнити рахунок для продовження користування послугами.\n\n";
        }

        $message .= "💳 Для поповнення рахунку використовуйте доступні способи оплати.\n";
        $message .= '📞 Питання? Зверніться до служби підтримки.';

        return $message;
    }

    private function handleRetryAuth(): void
    {
        try {
            // Trigger auth command for this user
            $this->authAction->handleAuthCommand($this->user->telegram_chat_id);

        } catch (\Exception $e) {
            Log::error('Error handling retryAuth callback', [
                'callback_data' => $this->callback_data,
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Виникла помилка при повторній спробі автентифікації. Використайте команду /login',
                'message_id' => $this->message_id,
                'parse_mode' => 'Markdown',
            ]);
        }
    }

    /**
     * Handle reminder settings menu display
     */
    private function handleReminderSettings(): void
    {
        try {
            $reminder = $this->paymentReminderRepository->firstOrCreate([
                'user_id' => $this->user->id,
            ]);

            $status = $reminder->enabled ? 'увімкнені' : 'вимкнені';
            $emoji = $reminder->enabled ? '🔔' : '🔕';

            $menuData = $this->getMenuData();
            $message = "{$emoji} **Налаштування нагадувань про оплату**\n\n".
                      "Поточний статус: нагадування **{$status}**\n\n".
                      $menuData['description'];

            // Decode keyboard if it's JSON string
            $keyboardData = is_string($menuData['keyboard'])
                ? json_decode($menuData['keyboard'], true)
                : $menuData['keyboard'];

            // Використовуємо TelegramCustomKeyboardService для модифікації клавіатури
            if ($reminder->enabled) {
                // Показуємо тільки кнопку вимкнення
                $disableButton = [
                    'text' => '🔕 Вимкнути нагадування',
                    'callback_data' => 'disableReminders',
                ];
                $modifiedKeyboard = $this->customKeyboardService->removeButton($menuData, 'enableReminders');
                $modifiedKeyboard = $this->customKeyboardService->updateButtonText($modifiedKeyboard, 'disableReminders', '🔕 Вимкнути нагадування');
            } else {
                // Показуємо тільки кнопку увімкнення
                $enableButton = [
                    'text' => '🔔 Увімкнути нагадування',
                    'callback_data' => 'enableReminders',
                ];
                $modifiedKeyboard = $this->customKeyboardService->removeButton($menuData, 'disableReminders');
                $modifiedKeyboard = $this->customKeyboardService->updateButtonText($modifiedKeyboard, 'enableReminders', '🔔 Увімкнути нагадування');
            }

            $keyboardJson = $this->customKeyboardService->toJson($modifiedKeyboard);

            $this->botService->informerBot()->editMessageText([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => $message,
                'message_id' => $this->message_id,
                'reply_markup' => $keyboardJson,
                'parse_mode' => 'Markdown',
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling reminder settings', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle enabling reminders
     */
    private function handleEnableReminders(): void
    {
        try {
            $reminder = $this->paymentReminderRepository->enableForUser($this->user);

            // Відправляємо підтвердження через injected service
            $this->notificationService->sendSettingsConfirmation($this->user->telegram_chat_id, true);

            // Повертаємось в меню налаштувань
            $this->callback_data = 'reminderSettings';
            $this->handleReminderSettings();

        } catch (\Exception $e) {
            Log::error('Error enabling reminders', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->sendReminderErrorMessage('❌ Не вдалося увімкнути нагадування. Спробуйте пізніше.');
        }
    }

    /**
     * Handle disabling reminders
     */
    private function handleDisableReminders(): void
    {
        try {
            $this->paymentReminderRepository->disableForUser($this->user);

            // Відправляємо підтвердження через injected service
            $this->notificationService->sendSettingsConfirmation($this->user->telegram_chat_id, false);

            // Повертаємось в меню налаштувань
            $this->callback_data = 'reminderSettings';
            $this->handleReminderSettings();

        } catch (\Exception $e) {
            Log::error('Error disabling reminders', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->sendReminderErrorMessage('❌ Не вдалося вимкнути нагадування. Спробуйте пізніше.');
        }
    }

    /**
     * Handle toggling reminders (used in reminder messages)
     */
    private function handleToggleReminders(): void
    {
        try {
            $reminder = $this->paymentReminderRepository->toggleForUser($this->user);
            $newStatus = $reminder->enabled;

            // Відправляємо підтвердження через injected service
            $this->notificationService->sendSettingsConfirmation($this->user->telegram_chat_id, $newStatus);

            Log::info('User toggled reminders', [
                'user_id' => $this->user->id,
                'telegram_chat_id' => $this->user->telegram_chat_id,
                'new_status' => $newStatus ? 'enabled' : 'disabled',
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling reminders', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
            ]);

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $this->user->telegram_chat_id,
                'text' => '❌ Не вдалося змінити налаштування нагадувань. Спробуйте пізніше.',
            ]);
        }
    }

    /**
     * Send error message for reminder operations
     */
    private function sendReminderErrorMessage(string $message): void
    {
        $this->botService->informerBot()->editMessageText([
            'chat_id' => $this->user->telegram_chat_id,
            'text' => $message,
            'message_id' => $this->message_id,
        ]);
    }
}
