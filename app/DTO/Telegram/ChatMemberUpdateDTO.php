<?php

namespace App\DTO\Telegram;

class ChatMemberUpdateDTO extends TelegramUpdateDTO
{
    public function __construct(
        public int $update_id,
        public TelegramUserDTO $from,
        public int $chat_id,
        public string $old_status,
        public string $new_status,
    ) {
        parent::__construct($update_id, 'my_chat_member', $from, $chat_id);
    }

    public function userJoined(): bool
    {
        return $this->old_status === 'left' && $this->new_status === 'member';
    }

    public function userLeft(): bool
    {
        return $this->old_status === 'member' && $this->new_status === 'left';
    }

    public function userBloked(): bool
    {
        return $this->old_status === 'member' && $this->new_status === 'kicked';
    }

    public function toArray(): array
    {
        return array_merge(
            parent::toArray(),
            [
                'old_status' => $this->old_status,
                'new_status' => $this->new_status,
            ]
        );
    }
}
