<?php

namespace App\Bots\FeedbackBot\Services;

use App\DTO\Telegram\TelegramUpdateDTO;
use App\Models\User;

class MediaMessageService
{
    public function __construct(
        private readonly SupportResponseService $supportResponseService,
    ) {}

    public function processMessageAndRespond(TelegramUpdateDTO $updates, User $customer): void
    {
        $message = $updates->toArray();

        $mediaTypes = [
            'sticker' => fn () => $this->handleStickerMessage($message, $customer),
            'photo' => fn () => $this->handlePhotoMessage($message, $customer),
            'video' => fn () => $this->handleVideoMessage($message, $customer),
            'video_note' => fn () => $this->handleVideoMessage($message, $customer),
            'voice' => fn () => $this->handleVoiceMessage($message, $customer),
            'document' => fn () => $this->handleDocumentMessage($message, $customer),
        ];

        foreach ($mediaTypes as $type => $handler) {
            if (array_key_exists($type, $message) && !empty($message[$type])) {
                $handler();
                return;
            }
        }

        // Handle text message if no media type found and text is not null
        if (!empty($message['text'])) {
            $this->handleTextMessage($message, $customer);
        }
    }

    private function handleTextMessage(array $message, User $customer): void
    {
        $this->supportResponseService->sendTextResponse(
            $customer,
            $message['text']
        );
    }

    private function handlePhotoMessage(array $message, User $customer): void
    {
        if (empty($message['photo']) || !is_array($message['photo']) || empty($message['photo'][0])) {
            return;
        }

        $photo = $message['photo'][0]; // Get the first photo size
        $this->supportResponseService->sendPhotoResponse(
            $customer,
            $photo['file_id'],
            $message['caption'] ?? null
        );
    }

    private function handleVideoMessage(array $message, User $customer): void
    {
        $videoKey = isset($message['video']) && !empty($message['video']) ? 'video' : 'video_note';
        
        if (empty($message[$videoKey]) || !isset($message[$videoKey]['file_id'])) {
            return;
        }

        $this->supportResponseService->sendVideoResponse(
            $customer,
            $message[$videoKey]['file_id'],
            $message['caption'] ?? null
        );
    }

    private function handleVoiceMessage(array $message, User $customer): void
    {
        if (empty($message['voice']) || !isset($message['voice']['file_id'])) {
            return;
        }

        $this->supportResponseService->sendVoiceResponse(
            $customer,
            $message['voice']['file_id']
        );
    }

    private function handleDocumentMessage(array $message, User $customer): void
    {
        if (empty($message['document']) || !isset($message['document']['file_id'])) {
            return;
        }

        $this->supportResponseService->sendDocumentResponse(
            $customer,
            $message['document']['file_id'],
            $message['caption'] ?? null
        );
    }

    private function handleStickerMessage(array $message, User $customer): void
    {
        if (empty($message['sticker']) || !isset($message['sticker']['file_id'])) {
            return;
        }

        $this->supportResponseService->sendStickerResponse(
            $customer,
            $message['sticker']['file_id']
        );
    }
}
