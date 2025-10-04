<?php

namespace App\Services;

use App\Helpers\Telegram\Keyboard;
use App\Models\GroupState;
use App\Models\User;

class ChatNotificationService
{
    public function __construct(
        private readonly TelegramBotService $telegramBotService,
        private readonly BillingApiFacade $billingApi,
    ) {}

    public function notifyGroupAboutNewChat(GroupState $group, User $user): void
    {
        $group_id = $group->group->id;
        $now = now()->toDateTimeString();

        $buttons = [
            ['text' => 'Взяти в Роботу', 'callback_data' => "get_ticket {$group_id}"],
        ];
        $inline_keyboard = Keyboard::make()->inline()->rowBuilder($buttons, 1);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => config('telegram.channels.feedback_bot.feedback_group'),
            'text' => "Нове повідомлення від Абона\n{$now}",
            'reply_markup' => $inline_keyboard,
        ]);
    }

    public function notifyAboutChatStart(GroupState $group, User $user): void
    {
        try {
            $userBillingInfoArray = $this->billingApi->getUserInfo($user->telegram_chat_id);
            $userBillingInfo = $this->formatUserInfo($userBillingInfoArray);
        } catch (\Exception $e) {
            $userBillingInfo = 'Інформацію про користувача не вдалось отримати';
        }

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $group->group->chat_id,
            'text' => __('messages.startNewChat'),
        ]);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $group->group->chat_id,
            'text' => __('messages.show_user_info, :info', ['info' => $userBillingInfo]),
        ]);
    }

    private function formatUserInfo(array $userInfo): string
    {
        $formatted = [];

        if (isset($userInfo['fio'])) {
            $formatted[] = "👤 ПІБ: {$userInfo['fio']}";
        }

        if (isset($userInfo['dogovor'])) {
            $formatted[] = "📄 Договір: {$userInfo['dogovor']}";
        }

        if (isset($userInfo['addr'])) {
            $formatted[] = "📍 Адреса: {$userInfo['addr']}";
        }

        if (isset($userInfo['tariff_name'])) {
            $formatted[] = "📦 Тариф: {$userInfo['tariff_name']}";
        }

        if (isset($userInfo['tariff_value'])) {
            $formatted[] = "💰 Вартість: {$userInfo['tariff_value']} грн";
        }

        return ! empty($formatted) ? implode("\n", $formatted) : 'Інформацію про користувача не знайдено';
    }

    public function notifyAboutChatEnd(GroupState $group): void
    {
        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $group->group->chat_id,
            'text' => __('messages.endChat'),
        ]);
    }

    public function notifyAboutAutoClose(GroupState $groupState): void
    {
        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => config('telegram.channels.feedback_bot.feedback_group'),
            'text' => __('messages.auto_endChat, :group', ['group' => $groupState->group->name]),
        ]);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $groupState->user->telegram_chat_id,
            'text' => __('messages.chatClose_notify_user'),
        ]);

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $groupState->group->chat_id,
            'text' => __('messages.endChat'),
        ]);
    }
}
