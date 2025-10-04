<?php

namespace App\Helpers\Telegram;

use Illuminate\Support\Collection;

class Keyboard extends Collection
{
    private bool $inline = false;

    public function inline()
    {
        $this->inline = true;

        return $this;
    }

    public function rowBuilder($buttons, $amount = 1): string
    {
        $countOfButtonsInRow = array_chunk($buttons, $amount);

        $keyboard = $this->baseKeyboard($countOfButtonsInRow);

        return json_encode($keyboard);
    }

    private function baseKeyboard($buttons)
    {
        return $this->inline
            ? ['inline_keyboard' => $buttons]
            : ['keyboard' => $buttons];
    }

    public function isInline()
    {
        return $this->inline;
    }
}
