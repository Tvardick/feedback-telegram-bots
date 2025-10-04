<?php

namespace App\Services;

use App\DTO\Telegram\TelegramUpdateDTO;
use App\Enums\BotType;
use App\Models\User;
use Telegram\Bot\Objects\Message;

class TelegramLogService
{
    public function __construct(
        private TelegramBotService $botService,
    ) {}

    public function debug(string $message, array $opt = [], BotType $botType = BotType::FEEDBACK): Message
    {
        $wtf = json_encode($opt, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->getBotByType($botType)->sendMessage([
            'chat_id' => $this->getLogChatId($botType),
            'text' => "🔧 Debug ({$botType->value}): {$message}\n{$wtf}",
            'parse_mode' => 'Markdown',
        ]);
    }

    public function info(TelegramUpdateDTO $dto, User $user, BotType $botType = BotType::FEEDBACK): Message
    {
        $info = $this->buildInfoMessage($dto, $user, $botType);

        return $this->getBotByType($botType)->sendMessage([
            'chat_id' => $this->getLogChatId($botType),
            'text' => $info,
            'parse_mode' => 'Markdown',
        ]);
    }

    public function error(\Exception $exception, TelegramUpdateDTO $dto, User $user, BotType $botType = BotType::FEEDBACK): Message
    {
        $info = $this->buildErrorMessage($exception, $dto, $user, $botType);

        return $this->getBotByType($botType)->sendMessage([
            'chat_id' => $this->getLogChatId($botType),
            'text' => $info,
            'parse_mode' => 'Markdown',
        ]);
    }

    /**
     * Simplified error logging for simple cases
     */
    public function simpleError(string $errorMessage, array $context = [], BotType $botType = BotType::FEEDBACK): Message
    {
        $contextJson = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        $text = "❌ **Error ({$botType->value})**\n";
        $text .= "Message: {$errorMessage}\n";
        if (!empty($context)) {
            $text .= "Context:\n```json\n{$contextJson}\n```";
        }
        $text .= "Time: " . now()->toDateTimeString();

        return $this->getBotByType($botType)->sendMessage([
            'chat_id' => $this->getLogChatId($botType),
            'text' => $text,
            'parse_mode' => 'Markdown',
        ]);
    }

    private function getBotByType(BotType $botType): \Telegram\Bot\Api
    {
        return match ($botType) {
            BotType::FEEDBACK => $this->botService->feedbackBot(),
            BotType::INFORMER => $this->botService->informerBot(),
        };
    }

    private function getLogChatId(BotType $botType): string
    {
        return match ($botType) {
            BotType::FEEDBACK => config('telegram.log_service.info_group.chat_id'),
            BotType::INFORMER => config('telegram.log_service.informer_group.chat_id', config('telegram.log_service.info_group.chat_id')),
        };
    }

    private function buildInfoMessage(TelegramUpdateDTO $dto, User $user, BotType $botType): string
    {
        $data = [
            'type' => '📊 Info',
            'bot' => $botType->value,
            'user' => $user->toArray(),
            'update' => $dto->toArray(),
            'timestamp' => now()->toDateTimeString(),
        ];

        return "🔔 **Telegram Update ({$botType->value})**\n```json\n".
               json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).
               "\n```";
    }

    private function buildErrorMessage(\Exception $exception, TelegramUpdateDTO $dto, User $user, BotType $botType): string
    {
        $data = [
            'type' => '❌ Error',
            'bot' => $botType->value,
            'error' => [
                'message' => $exception->getMessage(),
                'line' => $exception->getLine(),
                'file' => $exception->getFile(),
            ],
            'user' => $user->toArray(),
            'update' => $dto->toArray(),
            'timestamp' => now()->toDateTimeString(),
        ];

        return "❗ **Telegram Error ({$botType->value})**\n```json\n".
               json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).
               "\n```";
    }
}