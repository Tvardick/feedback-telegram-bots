<?php

namespace App\Services;

use App\Enums\BotType;
use App\Models\PaymentReminder;
use App\Repositories\Contracts\PaymentReminderRepositoryInterface;
use Illuminate\Support\Facades\Log;

class PaymentReminderNotificationService
{
    public function __construct(
        private readonly TelegramBotService $botService,
        private readonly TelegramKeyboardService $keyboardService,
        private PaymentReminderRepositoryInterface $paymentReminderRepository
    ) {}

    /**
     * Send payment reminder notification
     */
    public function sendReminder(PaymentReminder $reminder, array $balanceData, string $type): void
    {
        try {
            $user = $reminder->user;
            $currentBalance = (float) ($balanceData['balance'] ?? 0);

            $message = $this->buildReminderMessage($reminder, $currentBalance, $type);
            $keyboard = $this->buildPaymentKeyboard();

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $user->telegram_chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard),
            ]);

            // Оновлюємо статус нагадування
            $reminder->markReminderSent($type, $currentBalance);

            Log::info('Payment reminder sent successfully', [
                'user_id' => $user->id,
                'telegram_chat_id' => $user->telegram_chat_id,
                'reminder_type' => $type,
                'balance' => $currentBalance,
                'monthly_cost' => $reminder->total_monthly_cost,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send payment reminder', [
                'reminder_id' => $reminder->id,
                'user_id' => $reminder->user->id,
                'reminder_type' => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Build reminder message text
     */
    private function buildReminderMessage(PaymentReminder $reminder, float $balance, string $type): string
    {
        $daysLeft = $type === '3_days' ? 3 : 1;
        $needed = max(0, $reminder->total_monthly_cost - $balance);

        $message = "💰 **Нагадування про оплату**\n\n";
        $message .= "⏰ До списання абонплати: **{$daysLeft} ".$this->getDaysWord($daysLeft)."**\n\n";
        $message .= '💵 Поточний баланс: **'.number_format($balance, 2)." грн**\n";
        $message .= '💸 Сума до списання: **'.number_format($reminder->total_monthly_cost, 2)." грн**\n";
        $message .= '⚠️ Не вистачає: **'.number_format($needed, 2)." грн**\n\n";

        // Деталі послуг
        if ($reminder->hasAdditionalServices()) {
            $message .= "📋 **Ваші послуги:**\n";
            $message .= "• {$reminder->internet_tariff_name}: ".number_format($reminder->internet_tariff_cost, 2)." грн\n";
            $message .= "• {$reminder->additional_tariff_name}: ".number_format($reminder->additional_tariff_cost, 2)." грн\n\n";
        } else {
            $message .= "📋 **Ваш тариф:** {$reminder->internet_tariff_name} (".number_format($reminder->internet_tariff_cost, 2)." грн)\n\n";
        }

        // Додаткова інформація залежно від типу нагадування
        if ($type === '3_days') {
            $message .= "📅 У вас є ще 3 дні для поповнення рахунку.\n\n";
        } else {
            $message .= "🔴 **Останній день!** Завтра буде здійснено списання.\n\n";
        }

        $message .= '🔽 Оберіть зручний спосіб оплати:';

        return $message;
    }

    /**
     * Build payment keyboard with options
     */
    private function buildPaymentKeyboard(): array
    {
        try {
            // Отримуємо кнопки оплати з існуючої конфігурації
            $paymentButtons = $this->keyboardService->getButtonWithDescription('howItCosts', BotType::INFORMER);
            $buttons = $paymentButtons['keyboard']['inline_keyboard'] ?? [];

        } catch (\Exception $e) {
            Log::warning('Failed to load payment buttons, using fallback', [
                'error' => $e->getMessage(),
            ]);

            // Fallback кнопки якщо основні не завантажились
            $buttons = [
                [
                    ['text' => 'EasyPay', 'url' => 'https://easypay.ua/ru/catalog/internet/dominet-dogovir'],
                    ['text' => 'City24', 'url' => 'https://city24.ua/popolnit-internet/dominet'],
                ],
                [
                    ['text' => 'Portmone', 'url' => 'https://www.portmone.com.ua/r3/popovnyty-internet-dominet-kyivska-oblast'],
                ],
            ];
        }

        // Додаємо кнопку для вимкнення нагадувань
        $buttons[] = [
            ['text' => '🔕 Вимкнути нагадування', 'callback_data' => 'toggleReminders'],
        ];

        return ['inline_keyboard' => $buttons];
    }

    /**
     * Send test reminder (for debugging)
     */
    public function sendTestReminder(string $telegramChatId): void
    {
        try {
            $testMessage = "🧪 **Тестове нагадування про оплату**\n\n".
                          "Це тестове повідомлення системи нагадувань.\n".
                          'Якщо ви отримали це повідомлення, система працює коректно.';

            $keyboard = $this->buildPaymentKeyboard();

            $this->botService->informerBot()->sendMessage([
                'chat_id' => $telegramChatId,
                'text' => $testMessage,
                'parse_mode' => 'Markdown',
                'reply_markup' => json_encode($keyboard),
            ]);

            Log::info('Test payment reminder sent', [
                'telegram_chat_id' => $telegramChatId,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send test reminder', [
                'telegram_chat_id' => $telegramChatId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Send reminder settings confirmation
     */
    public function sendSettingsConfirmation(string $telegramChatId, bool $enabled): void
    {
        $status = $enabled ? 'увімкнені' : 'вимкнені';
        $emoji = $enabled ? '🔔' : '🔕';

        $message = "{$emoji} **Налаштування нагадувань оновлено**\n\n".
                   "Статус: нагадування **{$status}**\n\n";

        if ($enabled) {
            $message .= "📬 Ви будете отримувати нагадування:\n".
                       "• За 3 дні до списання абонплати\n".
                       "• За 1 день (якщо баланс залишиться недостатнім)\n\n".
                       'Умова: баланс менше суми щомісячного платежу';
        } else {
            $message .= "Ви більше не будете отримувати автоматичні нагадування про оплату.\n\n".
                       'Ви завжди можете увімкнути їх знову в налаштуваннях.';
        }

        try {
            $this->botService->informerBot()->editMessageText([
                'chat_id' => $telegramChatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send settings confirmation', [
                'telegram_chat_id' => $telegramChatId,
                'enabled' => $enabled,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get correct word form for days in Ukrainian
     */
    private function getDaysWord(int $days): string
    {
        return match ($days) {
            1 => 'день',
            2, 3, 4 => 'дні',
            default => 'днів'
        };
    }

    /**
     * Get reminder statistics
     */
    public function getReminderStats(): array
    {
        return [
            'total_sent_today' => $this->paymentReminderRepository->getEnabled()
                ->where('last_reminder_sent', '>=', today())->count(),
            'three_day_sent' => $this->paymentReminderRepository->getEnabled()
                ->where('last_reminder_type', '3_days')
                ->where('last_reminder_sent', '>=', today())->count(),
            'one_day_sent' => $this->paymentReminderRepository->getEnabled()
                ->where('last_reminder_type', '1_day')
                ->where('last_reminder_sent', '>=', today())->count(),
        ];
    }
}
