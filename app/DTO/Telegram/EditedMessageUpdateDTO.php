<?php

namespace App\DTO\Telegram;

class EditedMessageUpdateDTO extends TelegramUpdateDTO
{
    public function __construct(
        public int $update_id,
        public TelegramUserDTO $from,
        public int $chat_id,
        public string $chat_type,
        public int $message_id,
        public string $text,
    ) {
        parent::__construct($update_id, 'edited_message', $from, $chat_id);
    }

    public function toArray(): array
    {
        return array_merge(
            parent::toArray(),
            [
                'message_id' => $this->message_id,
                'text' => $this->text,
            ]
        );
    }
}
