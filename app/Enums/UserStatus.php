<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case CHATTING = 'chatting';
    case BLOCKED = 'blocked';
    case WAITING = 'waiting';
    case BANNED = 'banned';
    case REGISTRATION = 'registration';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function activeStatuses(): array
    {
        return [
            self::ACTIVE->value,
            self::CHATTING->value,
            self::REGISTRATION->value,
            self::WAITING->value,
        ];
    }

    public static function inactiveStatuses(): array
    {
        return [
            self::INACTIVE->value,
            self::BLOCKED->value,
            self::BANNED->value,
        ];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeStatuses(), true);
    }

    public function isInactive(): bool
    {
        return in_array($this->value, self::inactiveStatuses(), true);
    }

    public function isValid(): bool
    {
        return in_array($this->value, self::values(), true);
    }

    public function isInChat(): bool
    {
        return $this === self::CHATTING || $this === self::WAITING;
    }
}
