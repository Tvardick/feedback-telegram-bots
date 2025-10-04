<?php

namespace App\Enums;

enum TokenStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case USED = 'used';

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isUsed(): bool
    {
        return $this === self::USED;
    }

    public function values(): string
    {
        return $this->value;
    }

    public function activeStatuses(): array
    {
        return [
            self::PENDING,
            self::ACTIVE,
        ];

    }
}
