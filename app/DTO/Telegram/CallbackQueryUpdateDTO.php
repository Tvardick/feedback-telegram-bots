<?php

namespace App\DTO\Telegram;

class CallbackQueryUpdateDTO extends TelegramUpdateDTO
{
    public function __construct(
        public int $update_id,
        public TelegramUserDTO $from,
        public int $chat_id,
        public int $callback_query_id,
        public int $message_id,
        public string $data,
    ) {
        parent::__construct($update_id, 'callback_query', $from, $chat_id);
    }

    public function dataContains($needle): bool
    {
        return str_contains($this->data, $needle);
    }

    public function dataStartWith($prefix): bool
    {
        return str_start_with($this->data, $prefix);
    }

    public function getCallbackData(): string
    {
        return $this->data;
    }

    public function getMessageID(): int
    {
        return $this->message_id;
    }

    public function toArray(): array
    {
        return array_merge(
            parent::toArray(),
            [
                'callback_query_id' => $this->callback_query_id,
                'message_id' => $this->message_id,
                'data' => $this->data,
            ]
        );
    }
}
