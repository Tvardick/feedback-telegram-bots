<?php

namespace App\DTO\Telegram;

class TelegramUserDTO
{
    public function __construct(
        public int $id,
        public string $first_name,
        public ?string $username = null,
    ) {}

    public function getDisplayedName(): string
    {
        return $this->username ?? $this->first_name;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'username' => $this->username,
        ];
    }
}
