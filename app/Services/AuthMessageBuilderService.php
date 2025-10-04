<?php

namespace App\Services;

class AuthMessageBuilderService
{
    /**
     * Build success authentication message with user account information
     */
    public function buildSuccessMessage(array $userInfo): string
    {
        $message = "✅ *Успішна аутентифікація!*\n\n";

        if (! empty($userInfo['user_info']) && ! isset($userInfo['user_info']['error'])) {
            $info = $userInfo['user_info'];
            $message .= "👤 *Особисті дані:*\n";
            $message .= '• ПІБ: '.($info['fio'] ?? 'Н/Д')."\n";
            $message .= '• Договір: '.($info['dogovor'] ?? 'Н/Д')."\n";
            $message .= '• Адреса: '.($info['addr'] ?? 'Н/Д')."\n";

            // Додаємо статус доступу до інтернету
            $access = $info['access'] ?? 'false';
            $accessIcon = $access === 'true' ? '🟢' : '🔴';
            $accessText = $access === 'true' ? 'Активний' : 'Неактивний';
            $message .= "• Доступ до інтернету: {$accessIcon} {$accessText}\n\n";
        }

        if (! empty($userInfo['balance']) && ! isset($userInfo['balance']['error'])) {
            $balance = $userInfo['balance'];
            $message .= '💰 *Баланс:* '.($balance['balance'] ?? 'Н/Д')." грн\n\n";
        }

        if (! empty($userInfo['tariff']) && ! isset($userInfo['tariff']['error'])) {
            $tariff = $userInfo['tariff'];
            $message .= "📋 *Інтернет тариф:*\n";
            $message .= '• Назва: '.($tariff['tariff_name'] ?? 'Н/Д')."\n";
            $message .= '• Вартість: '.($tariff['tariff_value'] ?? 'Н/Д')." грн\n\n";
        }

        if (isset($userInfo['additional_service_tariff']) &&
            ($userInfo['additional_service_tariff']['tariff_name'] ?? null) !== 'null' &&
            ! isset($userInfo['additional_service_tariff']['error'])) {
            $additionalTariff = $userInfo['additional_service_tariff'];
            $message .= "📺 *Додаткові послуги:*\n";
            $message .= '• Назва: '.($additionalTariff['tariff_name'] ?? 'Н/Д')."\n";
            $message .= '• Вартість: '.($additionalTariff['tariff_value'] ?? 'Н/Д')." грн\n\n";
        }

        $message .= '🎛 Використовуйте команди бота для управління послугами.';

        return $message;
    }

    /**
     * Build success authentication message for FeedbackBot with InformerBot redirection
     */
    public function buildFeedbackBotSuccessMessage(array $userInfo): string
    {
        $message = "✅ *Успішна аутентифікація!*\n\n";

        if (! empty($userInfo['user_info']) && ! isset($userInfo['user_info']['error'])) {
            $info = $userInfo['user_info'];
            $message .= "👤 *Особисті дані:*\n";
            $message .= '• ПІБ: '.($info['fio'] ?? 'Н/Д')."\n";
            $message .= '• Договір: '.($info['dogovor'] ?? 'Н/Д')."\n";

            // Додаємо статус доступу до інтернету
            $access = $info['access'] ?? 'false';
            $accessIcon = $access === 'true' ? '🟢' : '🔴';
            $accessText = $access === 'true' ? 'Активний' : 'Неактивний';
            $message .= "• Доступ до інтернету: {$accessIcon} {$accessText}\n\n";
        }

        if (! empty($userInfo['balance']) && ! isset($userInfo['balance']['error'])) {
            $balance = $userInfo['balance'];
            $message .= '💰 *Баланс:* '.($balance['balance'] ?? 'Н/Д')." грн\n\n";
        }

        $message .= "🏠 *Особистий кабінет*\n";
        $message .= "Для повного доступу до особистого кабінету перейдіть до InformerBot:\n\n";
        $message .= "🔗 @Dominet\\_bot або знайдіть \"Dominet Informer Bot\"\n\n";
        $message .= "💡 В InformerBot ви зможете:\n";
        $message .= "• Переглядати детальну інформацію про послуги\n";
        $message .= "• Управляти тарифами та додатковими послугами\n";
        $message .= "• Отримувати повідомлення про стан рахунку\n\n";
        $message .= "📋 В FeedbackBot залишається доступним:\n";
        $message .= "• Команда /balance для перегляду балансу\n";
        $message .= "• Команда /credit для активації доступу до 7 днів\n";
        $message .= "• Зв\\'язок зі службою підтримки";

        return $message;
    }

    /**
     * Build failure authentication message with user-friendly error explanation
     */
    public function buildFailureMessage(string $error): string
    {
        $message = "❌ *Помилка автентифікації*\n\n";

        $message .= '🔍 *Причина:* ';

        // Translate technical errors to user-friendly Ukrainian text
        $errorMessage = $this->translateError($error);

        $message .= $errorMessage."\n\n";
        $message .= $this->getRecommendations()."\n\n";
        $message .= '🔄 Щоб спробувати знову, використайте команду /login';

        return $message;
    }

    /**
     * Translate technical error messages to user-friendly Ukrainian text
     */
    private function translateError(string $error): string
    {
        return match ($error) {
            'Login or password incorrect' => 'Неправильний логін або пароль',
            'Invalid or expired token' => 'Недійсний або застарілий токен автентифікації',
            'internal_error' => 'Внутрішня помилка сервера',
            'Authentication failed' => 'Помилка автентифікації',
            'User is blocked' => 'Обліковий запис заблоковано',
            'Service temporarily unavailable' => 'Сервіс тимчасово недоступний',
            default => $error
        };
    }

    /**
     * Get standard recommendations for authentication failures
     */
    private function getRecommendations(): string
    {
        return "💡 *Рекомендації:*\n".
               "• Перевірте правильність введених даних\n".
               "• Переконайтеся, що ваш обліковий запис активний\n".
               '• Спробуйте ще раз або зверніться до підтримки';
    }

    /**
     * Build notification message for service status updates
     */
    public function buildServiceStatusMessage(string $status, string $details = ''): string
    {
        $statusEmoji = match ($status) {
            'maintenance' => '🔧',
            'outage' => '⚠️',
            'resolved' => '✅',
            'degraded' => '🟡',
            default => 'ℹ️'
        };

        $statusText = match ($status) {
            'maintenance' => 'Технічні роботи',
            'outage' => 'Збій в роботі',
            'resolved' => 'Проблему вирішено',
            'degraded' => 'Зниження якості сервісу',
            default => 'Оновлення статусу'
        };

        $message = "{$statusEmoji} *{$statusText}*\n\n";

        if (! empty($details)) {
            $message .= $details."\n\n";
        }

        $message .= '📞 У разі питань зверніться до служби підтримки.';

        return $message;
    }

    /**
     * Build account information summary message
     */
    public function buildAccountSummaryMessage(array $accountData): string
    {
        $message = "📋 *Інформація про ваш обліковий запис*\n\n";

        if (isset($accountData['user_info']['fio'])) {
            $message .= "👤 ПІБ: *{$accountData['user_info']['fio']}*\n";
        }

        if (isset($accountData['user_info']['dogovor'])) {
            $message .= "📄 Договір: *{$accountData['user_info']['dogovor']}*\n";
        }

        if (isset($accountData['user_info']['addr'])) {
            $message .= "📍 Адреса: *{$accountData['user_info']['addr']}*\n";
        }

        // Додаємо статус доступу до інтернету
        if (isset($accountData['user_info']['access'])) {
            $access = $accountData['user_info']['access'];
            $accessIcon = $access === 'true' ? '🟢' : '🔴';
            $accessText = $access === 'true' ? 'Активний' : 'Неактивний';
            $message .= "🌐 Доступ до інтернету: *{$accessIcon} {$accessText}*\n";
        }

        if (isset($accountData['balance']['balance'])) {
            $message .= "💰 Баланс: *{$accountData['balance']['balance']} грн*\n";
        }

        return $message;
    }
}
