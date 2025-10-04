<?php

namespace App\Enums;

enum GroupStatus: string
{
    case FREE = 'free';
    case BUSY = 'busy';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isFree(): bool
    {
        return $this === self::FREE;
    }

    public function isBusy(): bool
    {
        return $this === self::BUSY;
    }
}
