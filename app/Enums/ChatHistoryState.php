<?php

namespace App\Enums;

enum ChatHistoryState: string
{
    case ACTIVE = 'active';
    case CLOSED = 'closed';
    case PENDING = 'pending';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isClosed(): bool
    {
        return $this === self::CLOSED;
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public static function activeStates(): array
    {
        return [
            self::ACTIVE->value,
            self::PENDING->value,
        ];
    }

    public function isActiveState(): bool
    {
        return in_array($this->value, self::activeStates(), true);
    }

    public static function closedStates(): array
    {
        return [
            self::CLOSED->value,
        ];
    }

    public function isClosedState(): bool
    {
        return in_array($this->value, self::closedStates(), true);
    }
}
