<?php

namespace App\Services;

use Telegram\Bot\Api;
use Telegram\Bot\BotsManager;

class TelegramBotService
{
    public function __construct(
        private readonly BotsManager $botManager,
    ) {}

    public function feedbackBot(): Api
    {
        return $this->botManager->bot('feedback_bot');
    }

    public function informerBot(): Api
    {
        return $this->botManager->bot('informer_bot');
    }
}
