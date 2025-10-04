<?php

namespace App\Bots\FeedbackBot\Services;

use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\BotType;
use App\Models\User;
use App\Services\TelegramLogService;
use Telegram\Bot\Objects\Message;

/**
 * Backward compatibility wrapper for FeedbackBot logging
 * Delegates to the global TelegramLogService
 */
class FeedbackLogService
{
    public function __construct(
        private TelegramLogService $telegramLogService,
    ) {}

    public function debug(string $message, array $opt = []): Message
    {
        return $this->telegramLogService->debug($message, $opt, BotType::FEEDBACK);
    }

    public function info(TelegramUpdateDTO $dto, User $user): Message
    {
        return $this->telegramLogService->info($dto, $user, BotType::FEEDBACK);
    }

    public function error(\Exception $exception, TelegramUpdateDTO $dto, User $user): Message
    {
        return $this->telegramLogService->error($exception, $dto, $user, BotType::FEEDBACK);
    }
}
