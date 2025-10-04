<?php

namespace App\Services;

use App\Enums\BotType;
use App\Models\Button;
use App\Models\DescriptionButton;

class TelegramKeyboardService
{
    public function getButtonWithDescription(string $name, BotType $bot_type): array
    {
        $button = Button::forBot($bot_type)->where('name', $name)->first();
        $description = DescriptionButton::forBot($bot_type)->where('name', $name)->first();

        if (! $button) {
            throw new \InvalidArgumentException("Button with name {$name} not found for bot type {$bot_type->value}");
        }

        if (! $description) {
            throw new \InvalidArgumentException("Description for button with name {$name} not found for bot type {$bot_type->value}");
        }

        return [
            'keyboard' => $button->createKeyboard(),
            'description' => $description->getDescription(),
            'button' => $button,
            'desctription_model' => $description,
        ];
    }

    public function getKeyboard(string $name, BotType $bot_type): array
    {
        $button = Button::forBot($bot_type)->where('name', $name)->first();
        if (! $button) {
            throw new \InvalidArgumentException("Button with name {$name} not found for bot type {$bot_type->value}");
        }

        return $button->createKeyboard();
    }

    public function getDescription(string $name, BotType $bot_type): string
    {
        $description = DescriptionButton::forBot($bot_type)->where('name', $name)->first();
        if (! $description) {
            throw new \InvalidArgumentException("Description for button with name {$name} not found for bot type {$bot_type->value}");
        }

        return $description->getDescription();
    }
}
