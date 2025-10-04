<?php

namespace App\DTO\Telegram;

abstract class TelegramUpdateDTO
{
    public function __construct(
        public int $update_id,
        public string $update_type,
        public TelegramUserDTO $from,
        public int $chat_id,
    ) {}

    public function isCommand(): bool
    {
        return $this instanceof MessageUpdateDTO;
    }

    public function isMessage(): bool
    {
        return $this instanceof MessageUpdateDTO;
    }

    public function isCallbackQuery(): bool
    {
        return $this instanceof CallbackQueryUpdateDTO;
    }

    public function idEditedMessage(): bool
    {
        return $this instanceof EditedMessageUpdateDTO;
    }

    public function toArray(): array
    {
        return [
            'update_id' => $this->update_id,
            'update_type' => $this->update_type,
            'from' => $this->from->toArray(),
            'chat_id' => $this->chat_id,
        ];
    }

    public function prettyPrint(): string
    {
        return json_encode($this->toArray(), JSON_PRETTY_PRINT);
    }

    public function getGroupChatID(): ?int
    {
        // Check if this is MessageUpdateDTO and has group chat type
        if ($this instanceof MessageUpdateDTO && $this->isGroupChat()) {
            return $this->chat_id;
        }

        return null;
    }
}
