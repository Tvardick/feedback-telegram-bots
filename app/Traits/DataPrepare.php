<?php

namespace App\Traits;

use App\Enums\BotType;

trait DataPrepare
{
    private static $filePathToButtons = __DIR__.'/../Menus/buttons.json';

    private static $filePathToDescriptions = __DIR__.'/../Menus/description.json';

    public function getButtons()
    {
        $content = file_get_contents(self::$filePathToButtons);

        if (! $content) {
            throw new \Exception('Buttons file not found or empty');
        }

        return json_decode($content, true) ?? [];
    }

    public function getDescriptions()
    {
        $content = file_get_contents(self::$filePathToDescriptions);

        if (! $content) {
            throw new \Exception('Descriptions file not found or empty');
        }

        return json_decode($content, true) ?? [];
    }

    public function getButtonForBot(BotType $botType): array
    {
        $allButtons = $this->getButtons();

        return $allButtons[$botType->value] ?? [];
    }

    public function getDescriptionForBot(BotType $botType): array
    {
        $allDescriptions = $this->getDescriptions();

        return $allDescriptions[$botType->value] ?? [];
    }
}
