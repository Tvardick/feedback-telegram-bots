<?php

namespace App\Contracts;

use App\DTO\Telegram\TelegramUpdateDTO;
use App\Models\User;

interface TelegramActionInterface
{
    /**
     * Handle the action.
     */
    public function handle(TelegramUpdateDTO $updates, User $user): void;

    /**
     * Determine if the action can handle the given updates.
     */
    public function canHandle(TelegramUpdateDTO $updates): bool;
}
