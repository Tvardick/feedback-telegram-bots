<?php

namespace App\DTO\Telegram;

class MessageUpdateDTO extends TelegramUpdateDTO
{
    public function __construct(
        public int $update_id,
        public TelegramUserDTO $from,
        public int $chat_id,
        public int $message_id,
        public ?string $text,
        public string $chat_type = 'private',
        public ?array $photo = null,
        public ?array $document = null,
        public ?array $video = null,
        public ?array $sticker = null,
        public ?string $caption = null
    ) {
        parent::__construct($update_id, 'message', $from, $chat_id);
    }

    public function hasText(): bool
    {
        return ! is_null($this->text) && trim($this->text) !== '';
    }

    public function getCommand(): string
    {
        return $this->text ? substr($this->text, 1) : '';
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function hasMedia(): bool
    {
        return ! is_null($this->photo)
            || ! is_null($this->document)
            || ! is_null($this->video)
            || ! is_null($this->sticker);
    }

    public function getMediaType(): ?string
    {
        if ($this->photo) {
            return 'photo';
        }
        if ($this->document) {
            return 'document';
        }
        if ($this->video) {
            return 'video';
        }
        if ($this->sticker) {
            return 'sticker';
        }

        return null;
    }

    public function isCommand(): bool
    {
        return $this->text && str_starts_with($this->text, '/');
    }

    public function isGroupChat(): bool
    {
        return $this->chat_type === 'group' || $this->chat_type === 'supergroup';
    }

    public function isPrivateChat(): bool
    {
        return $this->chat_type === 'private';
    }

    public function getChatType(): string
    {
        return $this->chat_type;
    }

    public function getMessageId(): int
    {
        return $this->message_id;
    }

    public function toArray(): array
    {
        return array_merge(
            parent::toArray(), [
                'message_id' => $this->message_id,
                'text' => $this->text,
                'chat_type' => $this->chat_type,
                'photo' => $this->photo,
                'document' => $this->document,
                'video' => $this->video,
                'sticker' => $this->sticker,
                'caption' => $this->caption,
            ]);
    }
}
