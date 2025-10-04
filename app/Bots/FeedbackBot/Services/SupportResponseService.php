<?php

namespace App\Bots\FeedbackBot\Services;

use App\Models\User;
use App\Services\TelegramBotService;

class SupportResponseService
{
    public function __construct(
        private readonly TelegramBotService $telegramBotService,
    ) {}

    public function sendTextResponse(User $customer, ?string $text): void
    {
        if (empty($text)) {
            return;
        }

        $this->telegramBotService->feedbackBot()->sendMessage([
            'chat_id' => $customer->telegram_chat_id,
            'text' => $text,
        ]);
    }

    public function sendPhotoResponse(User $customer, string $photoFileId, ?string $caption = null): void
    {
        $this->telegramBotService->feedbackBot()->sendPhoto([
            'chat_id' => $customer->telegram_chat_id,
            'photo' => $photoFileId,
            'caption' => $caption ?? '',
        ]);
    }

    public function sendVideoResponse(User $customer, string $videoFileId, ?string $caption = null): void
    {
        $this->telegramBotService->feedbackBot()->sendVideo([
            'chat_id' => $customer->telegram_chat_id,
            'video' => $videoFileId,
            'caption' => $caption ?? '',
        ]);
    }

    public function sendVoiceResponse(User $customer, string $voiceFileId): void
    {
        $this->telegramBotService->feedbackBot()->sendVoice([
            'chat_id' => $customer->telegram_chat_id,
            'voice' => $voiceFileId,
        ]);
    }

    public function sendDocumentResponse(User $customer, string $documentFileId, ?string $caption = null): void
    {
        $this->telegramBotService->feedbackBot()->sendDocument([
            'chat_id' => $customer->telegram_chat_id,
            'document' => $documentFileId,
            'caption' => $caption ?? '',
        ]);
    }

    public function sendStickerResponse(User $customer, string $stickerFileId): void
    {
        $this->telegramBotService->feedbackBot()->sendSticker([
            'chat_id' => $customer->telegram_chat_id,
            'sticker' => $stickerFileId,
        ]);
    }
}