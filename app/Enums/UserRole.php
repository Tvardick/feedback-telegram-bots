<?php

namespace App\Enums;

enum UserRole: string
{
    case CUSTOMER = 'customer';
    case SUPPORT = 'support';
    case ADMIN = 'admin';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isSupport(): bool
    {
        return $this === self::SUPPORT;
    }

    public function isCustomer(): bool
    {
        return $this === self::CUSTOMER;
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    public static function supportRoles(): array
    {
        return [
            self::SUPPORT->value,
            self::ADMIN->value,
        ];
    }

    public function canProvideSupport(): bool
    {
        return in_array($this->value, self::supportRoles(), true);
    }
}
