<?php

namespace App\Enums;

enum BotType: string
{
    case INFORMER = 'informer';
    case FEEDBACK = 'feedback';

    public function getDisplayedName(): string
    {
        return match ($this) {
            self::INFORMER => 'Informer bot',
            self::FEEDBACK => 'Feedback bot',
        };
    }
}
